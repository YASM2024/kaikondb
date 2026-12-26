<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\Controller;
use App\Models\Literature;
use App\Models\User;
use App\Models\Document;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class DocumentController extends Controller
{

    protected static $pdf_path = 'documents/';
    
    //
    public function show( Request $request ){
        if(!Auth::check()){
            abort(403, 'Unauthorized action.');
        }

        $user = Auth::user();

        // [編集タグをもつModerator] or [Administrator] のみアクセス可能
        if ($user->canManageContent()) {
            $documents = Document::where('literature_id', $request->literature_id)->get();
        } elseif ($user->isModerator()) {
            $tags = $user->tags->pluck('id');
            $documents = Document::where('literature_id', $request->literature_id)
                                ->whereIn('tag_id', $tags)->get();
        } else {
            abort(403, 'Unauthorized action.');
        }

        return $documents;
    }

    //
    public function upload(string $id, Request $request)
    {
        if (!Auth::check()) {
            abort(403, 'Unauthorized action.');
        }

        $literature = Literature::query()
            ->with('tags')
            ->where('random_id', $id)
            ->firstOrFail();

        $literatureId = (int) $literature->getKey();
        if ($literatureId <= 0) {
            return $this->uploadResponse($request, false, '文献IDを取得できませんでした。');
        }

        if ($request->filled('literature_id') && (int) $request->input('literature_id') !== $literatureId) {
            return $this->uploadResponse($request, false, '文献IDが一致しません。');
        }

        $user = Auth::user();
        $user->load(['roles', 'tags']);

        if (!$user->canManageContent() && !$user->sharesTagsWithLiterature($literature)) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'document_file' => ['bail', 'required', 'file', 'max:51200', 'extensions:pdf', 'mimes:pdf',
                function ($key, $file, $fail) {
                    if (! $this->hasPdfStructure($file->getPathname())) {
                        $fail('PDFの形式を確認できませんでした。');
                    }
                },
            ],
            'literature_id' => 'nullable|integer',
        ]);

        $uploadedFile = $request->file('document_file');
        if (!$uploadedFile) {
            return $this->uploadResponse($request, false, 'ファイルが選択されていません。');
        }

        $save_file_name = bin2hex(random_bytes(16)).'.pdf';
        $storedPath = null;
        $document = null;

        try {
            DB::transaction(function () use ($literature, $literatureId, $user, $uploadedFile, $save_file_name, &$storedPath, &$document) {
                $document = $literature->documents()->create([
                    'literature_id' => $literatureId,
                    'file_name' => $save_file_name,
                    'display_title' => '本文',
                    'user_id' => $user->id,
                    'tag_id' => $literature->getPrimaryTagId(),
                ]);

                if (!$document->exists || !$document->getKey()) {
                    throw new \RuntimeException('documentsテーブルへの登録に失敗しました。');
                }

                $storedPath = $uploadedFile->storeAs('documents', $save_file_name, 'local');
                if ($storedPath === false || !Storage::disk('local')->exists($storedPath)) {
                    throw new \RuntimeException('ファイルの保存に失敗しました。');
                }
            });
        } catch (\Throwable $e) {
            if ($storedPath !== null && $storedPath !== false) {
                Storage::disk('local')->delete($storedPath);
            }

            report($e);

            $message = '文献の登録に失敗しました。';
            if (config('app.debug')) {
                $message .= ' ('.$e->getMessage().')';
            }

            return $this->uploadResponse($request, false, $message);
        }

        $persisted = Document::query()
            ->whereKey($document->getKey())
            ->where('literature_id', $literatureId)
            ->exists();

        if (!$persisted) {
            if ($storedPath !== null && $storedPath !== false) {
                Storage::disk('local')->delete($storedPath);
            }

            return $this->uploadResponse($request, false, '文献の登録を確認できませんでした。');
        }

        return $this->uploadResponse($request, true, 'アップロードが完了しました。', [
            'document_id' => $document->getKey(),
            'file_name' => $save_file_name,
            'literature_id' => $literatureId,
        ]);
    }

    private function uploadResponse(Request $request, bool $result, string $message, array $extra = [])
    {
        $payload = array_merge([
            'result' => $result,
            'message' => $message,
        ], $extra);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($payload, $result ? 200 : 422);
        }

        return response($message, $result ? 200 : 422);
    }

    public function edit(Request $request)
    {
        if (!$request->isJson()) {
            return ['result' => false, 'message' => 'Invalid request format'];
        }
        $validatedData = $request->validate([
            'document_id' => 'required|string|max:5',
            'document_name' => 'required|string|max:10',
        ]);
        $document_id = $validatedData['document_id'];
        $document_name = $validatedData['document_name'];

        // [編集タグをもつModerator] or [Administrator] のみアクセス可能
        $required_tag_id = Document::where( 'id', $document_id )->first()->tag_id;
        if (!Auth::check() || 
                (!Auth::user()->canManageContent() && !Auth::user()->hasTag($required_tag_id))
            ) {
                abort(403, 'Unauthorized action.');
            }

        try {
            $document = Document::findOrFail($document_id);
            $document->update([
                'display_title' => $document_name
            ]);
            return ['result' => true, 'message' => 'Document updated successfully'];
        } catch (ModelNotFoundException $e) {
            return ['result' => false, 'message' => 'Document not found'];
        } catch (\Exception $e) {
            return ['result' => false, 'message' => 'An error occurred'];
        }
    }
    
    //
    public function delete(string $file_name): JsonResponse
    {
        $document = Document::where('file_name', $file_name)->firstOrFail();
        $user = Auth::user();
        abort_unless($user && ($user->canManageContent() || $user->hasTag($document->tag_id)), 403);

        $path = self::$pdf_path . $document->file_name;
        if (! Storage::disk('local')->exists($path) || ! Storage::disk('local')->delete($path)) {
            return response()->json(['message' => 'ファイル削除に失敗しました。'], 500);
        }

        if (! $document->delete()) {
            return response()->json(['message' => 'ファイル削除には成功しましたが、データベース処理に失敗しました。'], 500);
        }

        return response()->json(['message' => 'ファイル削除に成功しました。']);
    }

    // 従来の相互参照表と PDF 1.5 以降の相互参照ストリームに対応する。
    private function hasPdfStructure(string $path): bool
    {
        $file = new \SplFileObject($path, 'rb');
        if (! preg_match('/^%PDF-(1\.[0-7]|2\.0)[\r\n]/', $file->fread(10))) {
            return false;
        }

        $file->fseek(max(0, $file->getSize() - 4096));
        $tail = $file->fread(4096);
        if (! preg_match('/startxref\s+(\d+)\s+%%EOF\s*\z/', $tail, $match)) {
            return false;
        }

        $offset = (int) $match[1];
        if ($offset < 9 || $offset >= $file->getSize() || $file->fseek($offset) !== 0) {
            return false;
        }

        $xref = $file->fread(4096);
        return preg_match('/^xref\s+\d+\s+\d+\s/', $xref) === 1
            || preg_match('/^\d+\s+\d+\s+obj\s*<<.*?\/Type\s*\/XRef\b/s', $xref) === 1;
    }

    public function open(string $file_name)
    {
        $document = Document::where('file_name', $file_name)->firstOrFail();
        $user = Auth::user();
        abort_unless($user && ($user->canManageContent() || $user->hasTag($document->tag_id)), 403);

        $disk = Storage::disk('local');
        $path = self::$pdf_path.$document->file_name;
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $document->file_name, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
