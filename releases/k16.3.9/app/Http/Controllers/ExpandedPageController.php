<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

use App\Models\ExpandedPage;
use App\Support\HomeNotices;

class ExpandedPageController extends Controller
{
    /** @var list<string> expanded_pages の route_name として使用禁止（システム固定の /expanded/… 用） */
    private const RESERVED_EXPANDED_ROUTE_NAMES = ['developer'];

    private function isReservedExpandedRouteName(string $routeName): bool
    {
        $lower = strtolower($routeName);
        foreach (self::RESERVED_EXPANDED_ROUTE_NAMES as $reserved) {
            if (strtolower((string) $reserved) === $lower) {
                return true;
            }
        }

        return false;
    }

    private function reservedExpandedRouteNamesLabel(): string
    {
        return implode('、', self::RESERVED_EXPANDED_ROUTE_NAMES);
    }

    //
    public function index(){
        $expanded_pages = ExpandedPage::orderBy('seq', 'asc')->get();
        return view('kaikon::expanded.index', ['expanded_pages' => $expanded_pages]);
    }

    public function notices()
    {
        $items = HomeNotices::all();
        return view('kaikon::expanded.notices', ['items' => $items, 'version' => HomeNotices::version($items)]);
    }

    public function saveNotice(Request $request)
    {
        $data = $request->validate([
            'version' => 'required|string|size:64',
            'index' => 'required|integer|min:-1',
            'action' => 'required|in:save,delete',
        ]);
        $notice = null;
        if ($data['action'] === 'save') {
            $fields = $request->validate([
                'date' => 'required|date_format:Y-m-d',
                'category' => 'required|in:important,system,update',
                'title' => 'required|string|max:255',
                'body' => 'required|string|max:10000',
                'title_en' => 'nullable|required_with:body_en|string|max:255',
                'body_en' => 'nullable|required_with:title_en|string|max:10000',
            ]);
            $notice = [
                'date' => $fields['date'],
                'category' => $fields['category'],
                'ja' => ['title' => $fields['title'], 'body' => $fields['body']],
            ];
            if (isset($fields['title_en'])) {
                $notice['en'] = ['title' => $fields['title_en'], 'body' => $fields['body_en']];
            }
        }
        if (! HomeNotices::save($data['version'], (int) $data['index'], $notice)) {
            return to_route('expanded_page.notices')->withErrors(['version' => '一覧が変更されました。最新の内容をご確認ください。']);
        }

        return to_route('expanded_page.notices')->with('status', $notice ? 'お知らせを保存しました。' : 'お知らせを削除しました。');
    }

    private const LEGACY_CSV_FIELDS = ['route_name', 'title', 'title_en', 'body', 'body_en', 'seq', 'open'];
    private const CSV_FIELDS_V2 = [...self::LEGACY_CSV_FIELDS, 'page_type', 'summary', 'summary_en'];
    private const CSV_FIELDS = [...self::CSV_FIELDS_V2, 'notice_category'];

    public function export(Request $request)
    {
        $pages = ExpandedPage::orderBy('seq');
        if ($request->isMethod('post')) {
            $data = $request->validate(['ids' => ['required', 'string', 'regex:/\A[0-9]+(?:,[0-9]+)*\z/']]);
            $pages->whereIntegerInRaw('id', explode(',', $data['ids']));
        }

        return response()->streamDownload(function () use ($pages) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::CSV_FIELDS, ',', '"', '');
            foreach ($pages->cursor() as $page) {
                fputcsv($out, $page->only(self::CSV_FIELDS), ',', '"', '');
            }
            fclose($out);
        }, 'expanded-pages.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request)
    {
        $request->validate(['csv' => 'required|file|max:10240']);
        $file = $request->file('csv')->openFile();
        $file->setCsvControl(',', '"', '');
        if ($file->fread(3) !== "\xEF\xBB\xBF") {
            $file->rewind();
        }
        $fields = $file->fgetcsv();
        if (!in_array($fields, [self::CSV_FIELDS, self::CSV_FIELDS_V2, self::LEGACY_CSV_FIELDS], true)) {
            return back()->withErrors(['csv' => 'ダウンロードしたCSVと同じ列名・列順で保存してください。']);
        }

        $rows = [];
        while (($values = $file->fgetcsv()) !== false) {
            if ($values === [null]) {
                continue;
            }
            $number = count($rows) + 1;
            if (count($values) !== count($fields) || !mb_check_encoding($values, 'UTF-8')) {
                return back()->withErrors(['csv' => "データ{$number}件目の列数または文字コードが不正です。"]);
            }
            $row = array_combine($fields, $values);
            foreach (['summary', 'summary_en', 'notice_category'] as $field) {
                if (($row[$field] ?? null) === '') {
                    $row[$field] = null;
                }
            }
            $key = mb_strtolower($row['route_name']);
            $validator = Validator::make($row, [
                ...self::PAGE_DETAILS_RULES,
                'route_name' => ['required', 'max:255', 'regex:~^[^/\\\\?#\x00-\x20]+$~u', 'not_in:.,..'],
                'title' => 'required|max:255',
                'title_en' => 'max:255',
                'seq' => 'required|integer|min:1|max:2147483647',
                'open' => 'required|in:0,1',
            ]);
            if ($validator->fails() || isset($rows[$key]) || $this->isReservedExpandedRouteName($key)) {
                $error = $validator->errors()->first() ?: 'ルート名が重複しているか予約語です。';
                return back()->withErrors(['csv' => "データ{$number}件目：{$error}"]);
            }
            $rows[$key] = $row;
        }
        if (!$rows) {
            return back()->withErrors(['csv' => '取込対象がありません。']);
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                ExpandedPage::updateOrCreate(['route_name' => $row['route_name']], $row);
            }
            // 部分取込では同順位の既存ページを後ろへ送る。
            $pages = ExpandedPage::orderBy('seq')->orderBy('id')->get(['id', 'route_name', 'seq']);
            $pages = $pages->sortBy(fn ($page) => [(int) $page->seq, !isset($rows[mb_strtolower($page->route_name)])]);
            foreach ($pages->values() as $index => $page) {
                if ((int) $page->seq !== $index + 1) {
                    $page->update(['seq' => $index + 1]);
                }
            }
        });

        return redirect()->route('expanded_page.index')->with('imported', count($rows));
    }

    public function show($route_name){
        if ($this->isReservedExpandedRouteName((string) $route_name)) {
            return match (strtolower((string) $route_name)) {
                'developer' => view('kaikon::pages.developers'),
                default => abort(404),
            };
        }

        $expanded_page = ExpandedPage::where('route_name', '=', $route_name)
            ->where('open', '=', 1)->firstOrFail();
        $header = session('locale') == 'en' ? $expanded_page->title_en : $expanded_page->title;
        $body = session('locale') == 'en' ? $expanded_page->body_en : $expanded_page->body;
        return view('kaikon::expanded.show', ['header' => $header, 'body' => $body, 'createdAt' => $expanded_page->created_at]);
    }
    
    public function preview($route_name){
        $expanded_page = ExpandedPage::where('route_name', '=', $route_name)->firstOrFail();
        $header = session('locale') == 'en' ? $expanded_page->title_en.'[PREVIEW]' : $expanded_page->title.'[プレビュー]';
        $body = session('locale') == 'en' ? $expanded_page->body_en : $expanded_page->body;
        // <h2> を探索
        $body = preg_replace('/(<h2\b[^>]*>)(.*?)(<\/h2>)/isu','$1$2【プレビュー】$3', $body, 1, $h2Count);
        // <h3> を探索
        if ($h2Count === 0) {
            $body = preg_replace('/(<h3\b[^>]*>)(.*?)(<\/h3>)/isu', '$1$2【プレビュー】$3', $body, 1, $h3Count);
        }
        // <h4> を探索
        if ($h2Count === 0 && $h3Count === 0) {
            $body = preg_replace('/(<h4\b[^>]*>)(.*?)(<\/h4>)/isu', '$1$2【プレビュー】$3', $body, 1, $h4Count);
        }
        return view('kaikon::expanded.show', ['header' => $header, 'body' => $body, 'createdAt' => $expanded_page->created_at]);
    }

    public function showForm($route_name = null){
        if($route_name == null){
            $action_type = 'create';
            $page = null;
        }else{
            $action_type = 'edit';
            $page = ExpandedPage::where('route_name', '=', $route_name)->firstOrFail();
        }
        $seqs = ExpandedPage::orderBy('seq', 'asc')->pluck('seq')->toArray();

        return view('kaikon::expanded.form', [
            'page' => $page,
            'seqs' => $seqs,
            'action_type' => $action_type,
            'expandedPageReservedRouteNames' => self::RESERVED_EXPANDED_ROUTE_NAMES,
        ]);
    }

    private const PAGE_DETAILS_RULES = [
        'page_type' => 'sometimes|required|string|in:expanded_page,notice,both,none',
        'notice_category' => 'nullable|string|in:important,system,other|prohibited_if:page_type,expanded_page,none',
        'summary' => 'nullable|string|max:255',
        'summary_en' => 'nullable|string|max:255',
    ];

    public function create(Request $request){
        // バリデーションルール
        $inputs = $request->all();
        $rules = [
            ...self::PAGE_DETAILS_RULES,
            'route_name' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'seq' => 'required|integer'
        ];
        $validation = Validator::make($inputs, $rules);
        $validation->after(function ($validator) use ($request) {
            if ($this->isReservedExpandedRouteName((string) $request->input('route_name', ''))) {
                $validator->errors()->add(
                    'route_name',
                    '予約語：'.$this->reservedExpandedRouteNamesLabel().' は使用できません。'
                );
            }
        });
        if ($validation->fails()) {
            return [
                'res' => 1,
                'message' => $validation->errors()->first('route_name') ?: $validation->errors()->first() ?: '入力内容を確認してください。',
            ];
        }

        $newSeq = (int)$request->input('seq');
        DB::beginTransaction();
        try{
            ExpandedPage::where('seq', '>=', $newSeq)->increment('seq');
            ExpandedPage::create([
                ...$request->only(array_keys(self::PAGE_DETAILS_RULES)),
                'route_name' => $request->input('route_name'),
                'title' => $request->input('title'),
                'title_en' => $request->input('title_en') ?? $request->input('title'),
                'body' => $request->input('body'),
                'body_en' => $request->input('body_en') ?? $request->input('body'),
                'open' => 0,
                'seq' => $newSeq
            ]);
            DB::commit();
            return ['res' => 0];
        }catch(\Exception $e){
            DB::rollback();
            return ['res' => 1, 'message' => '保存に失敗しました。再度試してください。'];
        }
    }

    public function update(Request $request){
        // バリデーションルール
        $inputs = $request->all();
        $rules = [
            ...self::PAGE_DETAILS_RULES,
            'id' => 'required|integer',
            'route_name' => 'nullable|string|max:255',
            'title' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'body' => 'nullable|string',
            'body_en' => 'nullable|string',
            'open' => 'nullable|integer',
            'seq' => 'nullable|integer'
        ];
        $validation = Validator::make($inputs, $rules);
        if ($validation->fails()) {
            return [
                'res' => 1,
                'message' => $validation->errors()->first() ?: '入力内容を確認してください。',
            ];
        }
        $id = $request->input('id');
        if ($id == null) {
            return ['res' => 1, 'message' => '入力内容を確認してください。'];
        }

        $record = ExpandedPage::where('id', $id)->first();
        if (! $record) {
            return ['res' => 1, 'message' => '対象のページが見つかりません。'];
        }

        $submittedRouteName = (string) $request->input('route_name', '');
        if ($this->isReservedExpandedRouteName($submittedRouteName)
            && strtolower($submittedRouteName) !== strtolower($record->route_name)) {
            return [
                'res' => 1,
                'message' => '予約語：'.$this->reservedExpandedRouteNamesLabel().' は使用できません。',
            ];
        }

        $newSeq = $request->input('seq') !== null ? (int)$request->input('seq') : null;

        DB::beginTransaction();
        try{
            $oldSeq = (int) $record->seq;

            if($newSeq !== null){
                if ($newSeq > $oldSeq) {
                    // 例: seq 2 -> seq 5 の場合、3～5 のレコードは前詰め（seqを1減算）
                    ExpandedPage::whereBetween('seq', [$oldSeq + 1, $newSeq])->decrement('seq');
                } elseif ($newSeq < $oldSeq) {
                    // 例: seq 5 -> seq 2 の場合、2～4 のレコードは後ろシフト（seqを1加算）
                    ExpandedPage::whereBetween('seq', [$newSeq, $oldSeq - 1])->increment('seq');
                }
            }
            $record->fill($request->only(array_keys(self::PAGE_DETAILS_RULES)));
            if($request->input('title') !== null) { $record->title = $request->input('title'); }
            if($request->input('title') !== null) { $record->title_en = $request->input('title_en') ?? $request->input('title'); }
            if($request->input('body') !== null) { $record->body = $request->input('body'); }
            if($request->input('body') !== null) { $record->body_en = $request->input('body_en') ?? $request->input('body'); }
            if($newSeq !== null ) { $record->seq = $newSeq; }
            if($request->input('open') !== null) { $record->open = $request->input('open'); }
            $record->save();

            DB::commit();
            
        }catch(\Exception $e){

            DB::rollback();
            return ['res' => 1, 'message' => '保存に失敗しました。再度試してください。'];

        }
        
        return ['res'=> 0];
    }
    
    public function delete(Request $request){
        try{
            $id = $request->input('id');
            if($id == null) return ['res' => 1];
            $expanded_page = ExpandedPage::where('id', $id)->firstOrFail();
            $seq = $expanded_page->seq;
            $expanded_page->delete();
            ExpandedPage::where('seq', '>', $seq)->decrement('seq');
            return ['res' => 0];
        }catch(\Exception $e){
            return ['res' => 1];
        }
    }
}
