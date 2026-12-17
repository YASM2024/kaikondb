<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Response;
use Exception;

use App\Http\Controllers\Controller;

use App\Models\User;
use App\Models\Record;
use App\Models\RecordHistory;
use App\Models\Species;
use App\Models\Literature;
use App\Models\Municipality;
use App\Models\RecordingStatus;

class RecordController extends Controller
{

    private function assertCanAccessLiteratureById(int $literatureId): void
    {
        if (!Auth::check()) {
            abort(403, 'Unauthorized action.');
        }

        $literature = Literature::with('tags')->findOrFail($literatureId);
        $user = Auth::user();
        $user->load(['roles', 'tags']);

        if (!$user->canManageContent() && !$user->sharesTagsWithLiterature($literature)) {
            abort(403, 'Unauthorized action.');
        }
    }

    public function complete(Request $request) {
        $validation = Validator::make(
            $request->all(), ['literature_id' => 'required|integer|between:1,1000000']
        );
        if ($validation->fails()) {
            return ['result' => false, 'message' => '不正なリクエストが送信されました。'];
        }

        $this->assertCanAccessLiteratureById((int) $request->literature_id);

        try {
            $on = filter_var($request->on, FILTER_VALIDATE_BOOLEAN);
            $exists = RecordingStatus::where('literature_id', $request->literature_id)->exists();
            if ($on) {
                // ロックする場合
                if ($exists) { throw new Exception("文献ID {$request->literature_id}：既にロックされています。"); }
                RecordingStatus::create([
                    'literature_id' => $request->literature_id,
                    'completed_at' => now()
                ]);
            } else {
                // ロック解除する場合
                if (!$exists) { throw new Exception("文献ID {$request->literature_id}：ロックされていないレコードです。"); }
                RecordingStatus::where('literature_id', $request->literature_id)->delete();
            }
            return ['result' => true];
    
        } catch (\Exception $e) {
            \Log::error($e->getMessage());
            return ['result' => false, 'message' => $e->getMessage()];
        }
    }

    public function search()
    {
        return Record::query()
            ->join('literatures', 'literatures.id', '=', 'records.literature_id')
            ->whereNull('literatures.deleted_at')
            ->select([
                'records.id',
                'records.literature_id',
                'records.species_id',
                'records.is_collected',
                'literatures.year as publication_year',
            ])
            ->orderByDesc('literatures.year')
            ->orderByDesc('records.id')
            ->paginate(12);
    }

    public function show(){
        return 'show';
    }
    
    public function showImport(){
        return view('kaikon::records.import');
    }
    
    public function import( Request $request ){
        return 'import';
    }

    public function showCreate( Request $request ){
        $municipalities = Municipality::all();
        $action_type='create';
        $literature_id = $request->input('literature_id');
        if ($literature_id !== null && $literature_id !== '') {
            $this->assertCanAccessLiteratureById((int) $literature_id);


            $literature_info = Literature::join('journals', 'literatures.journal_id', '=', 'journals.id')
                ->where('literatures.id', '=', $literature_id)
                ->select('literatures.id AS aid')
                ->selectRaw( "CONCAT(author,',',year,'.',title,'.',journal_name_ja,'.',vol_no,':',page) AS summary" )
                ->firstOrFail()
                ->toArray();

            $status = RecordingStatus::where('literature_id', '=', $literature_id)->first();
            $locked = isset($status);
            if ($locked) {
                abort(423);
            }
                
        }

        return view('kaikon::records.form', [
            'municipalities' => $municipalities, 
            'literature_id' => @($literature_info['aid']), 
            'summary' => @($literature_info['summary']), 
            'action_type'=>$action_type,
        ]);
    }

    /* レコード作成
    */
    public function create(Request $request)
    {
        $inputs = $this->validateRequest($request);
        $this->assertCanAccessLiteratureById((int) $inputs['literature_id']);
        $inputs['user_id'] = Auth::id() ?? 1;
        $inputs['action_type'] = 'create';

        if ($this->isLiteratureLocked($inputs['literature_id'])) {
            abort(423);
        }

        $data = $this->prepareDisplayData($inputs);
        if ($request->verified) {
            if (!$this->createRecords($inputs)) {
                return "error!";
            }

            $data['verified'] = true;
            return view('kaikon::records.complete', ['data' => $data]);
        }
        
        return view('kaikon::records.confirm', ['data' => $data]);
    }

    /* バリデーションルール
    */  
    protected function validateRequest(Request $request)
    {
        return $request->validate([
            '_token' => 'required|string',
            'literature_id' => 'required|integer',
            'species_id' => 'required|integer',
            'municipality_ids_array' => 'required|array',
            'is_collected' => 'required|integer|in:0,1',
            'rdb' => 'nullable|string',
            'memo' => 'nullable|string',
            'verified' => 'boolean',
        ]);
    }

    /* 文献IDがロックされているか確認
    */
    protected function isLiteratureLocked(int $literatureId)
    {
        return RecordingStatus::where('literature_id', $literatureId)->exists();
    }


    /* 表示用データの準備
    */
    protected function prepareDisplayData(array $data)
    {
        $data['municipalities_array'] = Municipality::whereIn('municipality_code', $data['municipality_ids_array'])
            ->pluck('municipality_ja')
            ->toArray();

        $data['literature_summary'] = Literature::where('id', $data['literature_id'])->SelectSummaryShort()->value('summary_short');

        $species = Species::find($data['species_id']);
        $data['species'] = $species->species_ja . $species->species;

        return $data;
    }

    /* レコードの作成
    */
    protected function createRecords(array $data)
    {
        DB::beginTransaction();
        try {
            $municipalityList = Municipality::pluck('id', 'municipality_code')->toArray();

            foreach ($data['municipality_ids_array'] as $code) {
                $record = Record::create([
                    'species_id' => $data['species_id'],
                    'municipality_id' => $municipalityList[$code],
                    'literature_id' => $data['literature_id'],
                    'is_collected' => $data['is_collected'],
                    'memo' => $data['memo'],
                    'user_id' => $data['user_id'],
                    'tag_id' => Species::where('id', $data['species_id'])->value('order_id'),
                ]);
                RecordHistory::recordFrom($record, 'create', Auth::id());
            }

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollback();
            return false;
        }
    }

    protected function updateRecords(array $data)
    {
        DB::beginTransaction();
        try {
            $municipalityList = Municipality::pluck('id', 'municipality_code')->toArray();

            $existingRecords = Record::where('literature_id', $data['literature_id'])
                ->where('species_id', $data['species_id'])
                ->get();
            foreach ($existingRecords as $existingRecord) {
                RecordHistory::recordFrom($existingRecord, 'delete', Auth::id());
            }

            Record::where('literature_id', $data['literature_id'])
                ->where('species_id', $data['species_id'])->delete();
            foreach ($data['municipality_ids_array'] as $code) {
                $record = Record::create([
                    'species_id' => $data['species_id'],
                    'municipality_id' => $municipalityList[$code],
                    'literature_id' => $data['literature_id'],
                    'is_collected' => $data['is_collected'],
                    'memo' => $data['memo'],
                    'user_id' => $data['user_id'],
                ]);
                RecordHistory::recordFrom($record, 'edit', Auth::id());
            }

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollback();
            return false;
        }
    }

    protected function devideLiteratureAndSpeciesId(string $literature_species)
    {
        $literature_random_id = explode("_", $literature_species)[0];
        return [
            'literature_random_id' => $literature_random_id,
            'literature_id' => Literature::where('random_id', $literature_random_id)->value('id'),
            'species_id' => explode("_", $literature_species)[1],
        ];
    }

    public function showEdit(string $literature_species){
        try{
            $literature_id = $this->devideLiteratureAndSpeciesId($literature_species)['literature_id'];
            $species_id = $this->devideLiteratureAndSpeciesId($literature_species)['species_id'];
        }catch(\Exception $e){
            abort(404);
        }
        
        $this->assertCanAccessLiteratureById((int) $literature_id);

        $municipalities = Municipality::all();
        $action_type = 'edit';

        $status = RecordingStatus::where('literature_id', $literature_id)->first();
        $locked = isset($status);
        if ($locked) {
            abort(423, 'Literature is locked.');
        }

        //文献データ
        $literature_info = Literature::join('journals', 'literatures.journal_id', '=', 'journals.id')
            ->where('literatures.id', '=', $literature_id)
            ->select('literatures.id AS aid')
            ->selectRaw( "CONCAT(author,',',year,'.',title,'.',journal_name_ja,'.',vol_no,':',page) AS summary" )
            ->firstOrFail()
            ->toArray();
        
        //種データ
        $species_info = Record::join('speciess', 'records.species_id', '=', 'speciess.id')
            ->where('speciess.id', '=', $species_id)
            ->select('speciess.id AS sid')
            ->selectRaw( "CONCAT(species_ja,' ',species) AS species_all" )
            ->firstOrFail()
            ->toArray();

        //レコード
        $record = Record::join('municipalities', 'records.municipality_id', '=', 'municipalities.id')
            ->where('species_id', '=', $species_id)
            ->where('literature_id', '=', $literature_id);
        $recorded_municipalities = $record->pluck('municipalities.municipality_code')->toArray();
        $recorded_is_collected = $record->first()->is_collected;

        return view('kaikon::records.form', [
            'species_id' => $species_id,
            'municipalities' => @($municipalities), 
            'recorded_municipalities' => $recorded_municipalities,
            'recorded_is_collected' => $recorded_is_collected,
            'species_all' => $species_info['species_all'],
            'literature_id' => @($literature_info['aid']), 
            'summary' => @($literature_info['summary']), 
            'action_type'=>$action_type,
        ]);
    }

    

    /* レコード編集 */
    public function edit(Request $request)
    {
        $inputs = $this->validateRequest($request);
        $inputs['user_id'] = Auth::id() ?? 1;
        $inputs['action_type'] = 'edit';


        // 記事がロックされている場合は編集不可
        if ($this->isLiteratureLocked($inputs['literature_id'])) {
            abort(423, 'Literature is locked.');
        }
        
        $this->assertCanAccessLiteratureById((int) $inputs['literature_id']);

        $data = $this->prepareDisplayData($inputs);


        if ($request->verified) {
            if (!$this->updateRecords($inputs)) {
                return "error!";
            }

            $data['verified'] = true;
            return view('kaikon::records.complete', ['data' => $data]);
        }

        return view('kaikon::records.confirm', ['data' => $data]);
    }


    /* レコード編集 */
    public function delete(Request $request)
    {
        $literature_id = $request->literature_id;
        $species_id = $request->species_id;

        if ($this->isLiteratureLocked($literature_id)) {
            abort(423, 'Literature is locked.');
        }
        
        $this->assertCanAccessLiteratureById((int) $literature_id);

        DB::beginTransaction();
        if (!$this->deleteRecords($literature_id, $species_id)) {
            DB::rollback();
            return "error!";
        }
        DB::commit();
        return redirect()->route('record.create', ['literature_id' => $literature_id]);
    }

    protected function deleteRecords(int $literature_id, int $species_id)
    {
        $this->assertCanAccessLiteratureById($literature_id);

        try {
            $records = Record::where('literature_id', $literature_id)
                ->where('species_id', $species_id)
                ->get();
            foreach ($records as $record) {
                RecordHistory::recordFrom($record, 'delete', Auth::id());
            }

            Record::where('literature_id', $literature_id)
                ->where('species_id', $species_id)
                ->delete();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function download(){
        // [編集タグをもつModerator] or [Administrator] のみアクセス可能
        if (!Auth::check()){
                abort(403, 'Unauthorized action.');
            }
        if (Auth::user()->canManageContent()){
            $records = Record::all();
        }
        elseif (Auth::user()->isModerator()){
            $tags = Auth::user()->tags->pluck('id')->toArray();
            $records = Record::whereIn('tag_id', $tags)->get();
        }else{
            abort(403, 'Unauthorized action.');
        }
        // CSVデータ生成
        $stream = fopen('php://temp', 'w');
        $csvheader = '"id","literature_id","species_id","municipality_id","memo","user_id","created_at","updated_at","deleted_at","is_collected"'."\n";
        fwrite($stream, $csvheader);
        foreach ($records as $record) {
            $csvdata = array(
                $record->id,
                $record->literature_id,
                $record->species_id,
                $record->municipality_id,
                $record->memo,
                $record->user_id,
                $record->created_at,
                $record->updated_at,
                $record->deleted_at,
                $record->is_collected,
            );
            fwrite($stream, "\"" . implode("\",\"", $csvdata) . "\"\n");
        }

        rewind($stream);                      //ファイルポインタを先頭に戻す
        $csv = stream_get_contents($stream);
        $csv = mb_convert_encoding($csv,'UTF-8');

        fclose($stream);

        $headers = array(
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=records.csv'
        );

        return Response::make($csv, 200, $headers);
    }

}
