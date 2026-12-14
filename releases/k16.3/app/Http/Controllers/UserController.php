<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

// use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;

use Intervention\Image\ImageManager;
use Carbon\Carbon;

use App\Models\User;
use App\Models\Role;
use App\Models\RoleUser;

use App\Models\Profile;
use App\Models\UserLoginLog;

use App\Models\Literature;
use App\Models\Record;
use App\Models\Photo;
use App\Models\Specimen;
use App\Models\Tag;

use Illuminate\Database\Eloquent\SoftDeletes;


class UserController extends Controller
{
    private const TAGGABLE_ROLE_CODES = ['010', '900'];

    public function showOpenProfile($id)
    {
        $profile = Profile::where('user_id', $id)
            ->select('id', 'show_name', 'icon', 'description')
            ->first();

        if (!$profile) {
            $profile = Profile::where('user_id', -1)
                ->select('id', 'show_name', 'icon', 'description')
                ->firstOrFail();
        }
        return $profile->toArray();
    }

    //
    public function showUsers(Request $request)
    {
        return view('kaikon::pages.users', [
            'users' => User::with(['roles', 'tags', 'profile'])->orderBy('id')->get(),
            'roles' => Role::orderBy('code')->get(),
            'assignableRoles' => Role::assignable()->orderBy('code')->get(),
            'tags' => Tag::orderBy('name')->get(),
            'usedRoleIds' => $request->query('tab') === 'roles'
                ? DB::table('role_user')->distinct()->pluck('role_id')->flip() : collect(),
            'usedTagIds' => $request->query('tab') === 'tags' ? $this->usedTagIds()->flip() : collect(),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('createUser', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ]);

        User::create($validated);

        return redirect()->route('admin.showUsers')
            ->with('notice', 'ユーザを追加しました。本人がログインすると認証メールが送信されます。');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('createRole', [
            'code' => ['required', 'string', 'regex:/^[0-9]{3}$/', Rule::notIn(Role::SYSTEM_CODES), 'unique:roles,code'],
            'name' => ['required', 'string', 'max:255', Rule::notIn(Role::SYSTEM_NAMES), 'unique:roles,name'],
        ]);
        Role::create($validated);

        return redirect()->route('admin.showUsers', ['tab' => 'roles'])->with('notice', 'ロールを追加しました。');
    }

    public function deleteRole(Role $role): RedirectResponse
    {
        return DB::transaction(function () use ($role) {
            $role = Role::lockForUpdate()->findOrFail($role->id);
            if ($role->isSystemRole() || DB::table('role_user')->where('role_id', $role->id)->exists()) {
                return back()->withErrors(['role' => '標準ロールと使用中のロールは削除できません。']);
            }
            $role->delete();

            return redirect()->route('admin.showUsers', ['tab' => 'roles'])->with('notice', 'ロールを削除しました。');
        });
    }

    public function saveTag(Request $request, ?Tag $tag = null)
    {
        $tag ??= new Tag();
        $validated = $request->validateWithBag($tag->exists ? 'default' : 'createTag', [
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('tags')->ignore($tag)],
        ]);
        $tag->fill($validated)->save();

        return redirect()->route('admin.showUsers', ['tab' => 'tags'])->with('notice', 'タグを保存しました。');
    }

    private function usedTagIds(?int $id = null): \Illuminate\Support\Collection
    {
        $ids = collect();
        foreach (['tag_user', 'literature_tag', 'documents', 'records', 'literatures_history', 'records_history'] as $table) {
            if (! Schema::hasColumn($table, 'tag_id')) {
                continue;
            }
            $query = DB::table($table)->whereNotNull('tag_id');
            if ($id !== null) {
                $query->where('tag_id', $id);
            }
            $ids = $ids->concat($query->distinct()->pluck('tag_id'));
        }

        return $ids;
    }

    public function deleteTag(Tag $tag)
    {
        return DB::transaction(function () use ($tag) {
            $tag = Tag::lockForUpdate()->findOrFail($tag->id);
            if ($this->usedTagIds($tag->id)->isNotEmpty()) {
                return back()->withErrors(['tag' => '使用中のタグは削除できません。']);
            }
            $tag->delete();

            return redirect()->route('admin.showUsers', ['tab' => 'tags'])->with('notice', 'タグを削除しました。');
        });
    }

    public function show($id) {
        $anonymous = Profile::where('user_id', '=', '-1')->first();
        $user = User::with('profile', 'roles', 'tags')->findOrFail($id);

        $user->admin = $user->isAdmin();
        $user->show_name = $user->profile->show_name ?? $user->name;
        $user->description = $user->profile->description ?? '';
        $user->icon      = $user->profile->icon ?? $anonymous?->icon ?? 'anonymousIcon.svg';

        $tmp = implode(",", collect($user->roles ?? [])->pluck('code')->toArray());
        $tagIds = $user->tags->pluck('id')->implode(',');

        $user->email_verified = isset($user->email_verified_at);
        $user->is_active      = $user->is_active == 1;
        $user->last_login     = $user->last_login();

        // 不要なプロパティの削除（モデルの$hiddenやAPI Resourceの使用を検討）
        unset($user->roles, $user->created_at, $user->updated_at, $user->profile, $user->email_verified_at);
        $user->unsetRelation('tags');
        $user->roles = $tmp;
        $user->tags = $tagIds;

        return $user;
    }

    public function update($id, Request $request)
    {

        if (!ctype_digit((string) $id)) { return ['res' => 1, 'errors' => 'Invalid user id']; }

        $rules = [
            'icon' => 'sometimes|nullable|image|max:1024',
            'email' => 'sometimes|nullable|string|email',
            'show_name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string|max:255',
            'roles' => 'sometimes|nullable',
            'tags' => 'sometimes|nullable',
            'is_active' => 'sometimes|nullable',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return ['res' => 1, 'errors' => $validator->errors()];
        }

        $inputs = $validator->validated();

        $user = User::with(['roles', 'tags'])->find($id);
        if (!$user) {
            return ['res' => 1, 'errors' => 'User not found'];
        }

        $profile = Profile::firstOrCreate(
            ['user_id' => $id],
            [
                'show_name' => $user->name ?? '未設定',
                'description' => '自己紹介文がありません',
                'icon' => 'anonymousIcon.svg',
            ]
        );

        $currentUser = Auth::check() ? Auth::user() : null;
        $isAdmin = $currentUser ? $currentUser->isAdmin() : false;
        $isMe = $this->isMe((string) $id);

        // 実際に更新すべき入力だけを判定
        $hasEmail = $request->filled('email');
        $hasShowName = array_key_exists('show_name', $inputs) && $inputs['show_name'] !== null;
        $hasRoles = array_key_exists('roles', $inputs) && $inputs['roles'] !== null && $inputs['roles'] !== '';
        $hasTags = array_key_exists('tags', $inputs) && $inputs['tags'] !== null && $inputs['tags'] !== '';
        $hasIsActive = array_key_exists('is_active', $inputs) && $inputs['is_active'] !== null && $inputs['is_active'] !== '';

        // 管理者専用項目の事前チェック
        if ($hasRoles || $hasTags) {
            if (!$isAdmin) {
                return ['res' => 1, 'errors' => 'Only administrators can edit roles and tags.'];
            }
            if ($isMe) {
                return ['res' => 1, 'errors' => 'You cannot edit your own roles or tags.'];
            }
        }

        if ($hasIsActive) {
            if (!$isAdmin) {
                return ['res' => 1, 'errors' => 'Only administrators can edit status.'];
            }
            if ($isMe) {
                return ['res' => 1, 'errors' => 'You cannot edit your own status.'];
            }
        }

        // roles を先に解釈
        $roleCodes = null;
        if ($hasRoles) {
            $roleCodes = $this->parseRoleCodes($inputs['roles']);
            $assignable = Role::assignable()->pluck('code')->all();
            if ($user->isAdmin() || $roleCodes === null || array_diff($roleCodes, $assignable)) {
                return ['res' => 1, 'errors' => 'Invalid roles value'];
            }
        }

        // is_active を先に解釈
        $isActive = null;
        if ($hasIsActive) {
            $isActive = $this->parseBoolean($inputs['is_active']);
            if ($isActive === null) {
                return ['res' => 1, 'errors' => 'Invalid is_active value'];
            }
        }

        $tagIds = null;
        if ($hasTags) {
            $tagIds = $this->parseTagIds($inputs['tags']);
            if ($tagIds === null) {
                return ['res' => 1, 'errors' => 'Invalid tags value'];
            }

            $invalidTagIds = $this->findInvalidTagIds($tagIds);
            if ($invalidTagIds !== []) {
                return ['res' => 1, 'errors' => 'Invalid tag ids: ' . implode(', ', $invalidTagIds)];
            }
        }

        DB::beginTransaction();

        try {
            // アイコン
            if ($request->hasFile('icon')) {
                $photo = $request->file('icon');
                $baseName = $profile->show_name ?? $user->name ?? 'user';
                $imgFileName = now()->format('YmdHisu') . crc32($baseName) . '.png';

                $imageManager = ImageManager::gd();
                $img = $imageManager->read($photo);
                $img->scaleDown(width: 200)
                    ->save(storage_path('app/public/profile/' . $imgFileName));

                $profile->icon = $imgFileName;
            }

            // メール
            // null / 空文字は更新しない
            if ($hasEmail) {
                $newEmail = trim((string) $request->input('email'));
                if ($newEmail !== '' && $newEmail !== $user->email) {
                    $user->email = $newEmail;
                    $user->email_verified_at = null;
                    // 必要ならここで認証メール送信
                }
            }

            if (array_key_exists('description', $inputs)) {
                $profile->description = $inputs['description'] ?? '';
            }

            // 公開名
            if ($hasShowName) {
                $profile->show_name = (string) $inputs['show_name'];
            }

            // 権限
            if ($hasRoles) {
                $roleIds = Role::whereIn('code', $roleCodes)
                    ->pluck('id')
                    ->unique()
                    ->toArray();

                $user->roles()->sync($roleIds);
            }

            // 担当タグ
            if ($hasRoles || $hasTags) {
                $user->load('roles');
                $effectiveRoleCodes = $hasRoles
                    ? $roleCodes
                    : $user->roles->pluck('code')->toArray();

                if ($this->roleCodesUseTags($effectiveRoleCodes)) {
                    if ($hasTags) {
                        $user->tags()->sync($tagIds);
                    } elseif ($hasRoles) {
                        $user->tags()->sync([]);
                    }
                } else {
                    $user->tags()->detach();
                }
            }

            // ステータス
            if ($hasIsActive) {
                $user->is_active = (int) $isActive;
                if ($isActive) {
                    $user->login_failed = 0;
                }
            }

            $user->save();
            $profile->save();

            DB::commit();

            return ['res' => 0];
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return [
                'res' => 1,
                'errors' => $e->getMessage(),
            ];
        }
    }

    private function formatTagsDisplay(User $user): string
    {
        if (!$user->usesTags()) {
            return '';
        }

        if ($user->tags->isEmpty()) {
            return 'タグなし';
        }

        return $user->tags->sortBy('id')->pluck('name')->implode('; ');
    }

    private function roleCodesUseTags(array $roleCodes): bool
    {
        return count(array_intersect($roleCodes, self::TAGGABLE_ROLE_CODES)) > 0;
    }

    /** @return list<int> */
    private function findInvalidTagIds(array $tagIds): array
    {
        if ($tagIds === []) {
            return [];
        }

        $validIds = Tag::whereIn('id', $tagIds)->pluck('id')->map(fn ($id) => (int) $id)->all();

        return array_values(array_diff($tagIds, $validIds));
    }

    private function parseTagIds($value): ?array
    {
        if (is_array($value)) {
            $tagIds = $value;
        } elseif (is_string($value)) {
            $trimmed = trim($value);

            if ($trimmed === '') {
                return null;
            }

            $decoded = json_decode($trimmed, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $tagIds = $decoded;
            } else {
                $tagIds = array_map('trim', explode(',', $trimmed));
            }
        } else {
            return null;
        }

        $tagIds = array_map(function ($item) {
            if (is_int($item)) {
                return $item;
            }
            if (is_string($item) && ctype_digit(trim($item))) {
                return (int) trim($item);
            }

            return null;
        }, $tagIds);

        $tagIds = array_values(array_unique(array_filter($tagIds, fn ($item) => $item !== null)));

        return $tagIds;
    }

    private function parseRoleCodes($value): ?array
    {
        if (is_array($value)) {
            $roleCodes = $value;
        } elseif (is_string($value)) {
            $trimmed = trim($value);

            if ($trimmed === '') {
                return null;
            }

            $decoded = json_decode($trimmed, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $roleCodes = $decoded;
            } else {
                // "010,090" のような文字列にも対応
                $roleCodes = array_map('trim', explode(',', $trimmed));
            }
        } else {
            return null;
        }

        $roleCodes = array_map(function ($item) {
            if (is_string($item)) {
                return trim($item);
            }
            if (is_int($item)) {
                return (string) $item;
            }
            return '';
        }, $roleCodes);

        $roleCodes = array_values(array_unique(array_filter($roleCodes, function ($item) {
            return $item !== '';
        })));

        return $roleCodes;
    }

    private function parseBoolean($value): ?bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    private function isMe(string $user_id): bool
    {
        return Auth::id() === (int) $user_id;
    }

    /**
     * プロフィールエリア
     * 
     */

    
    /**
     * プロフィール編集画面表示
     */

    public function showProfile(Request $request)
    {
        // if (Auth::check() && !Auth::user()->hasVerifiedEmail()){
        //     return redirect()->route('verification.notice');
        // }

        $user = Auth::user()->load('profile', 'roles', 'tags');
        $user->last_login = $user->last_login();

        $profile = Auth::user()->profile;
        if(!$profile) {
            $profile = new Profile();
            $profile->user_id = $user->id;
            $profile->icon = 'anonymousIcon.svg';
            $profile->show_name = '未設定';
            $profile->description = '自己紹介文がありません';
            $profile->save();
        }
        return view('kaikon::profile.edit', [
            'user' => $user,
            'profile' => $profile,
            'tagsDisplay' => $this->formatTagsDisplay($user),
        ]);
    }

    public function updateProfile(Request $request){
        $inputs = $request->all();
        $rules = [
            'icon'=>'nullable|image|max:1024', //kbyte  // error
            'email' => 'nullable | string', 
            'show_name' => 'nullable | string', 
            'description' => 'nullable | string | max:400', 
        ];

        $validator = Validator::make($inputs, $rules);
        if ($validator->fails()) {
            return ['res' => 1, 'errors' => $validator->errors()];
        }
    
        DB::beginTransaction();
        try {
            $user = Auth::user();
            $user_edit_flag = false;
            if (!$user) { return ['res' => 1, 'errors' => 'User not found']; }    
            // ユーザーのプロフィールを取得（関係モデルを仮定）
            $profile = $user->profile ?? new Profile();
            $profile_edit_flag = false;
            if (isset($inputs['show_name'])) { 
                $profile->show_name = $inputs['show_name'];
                $profile_edit_flag = true;
            }
            if (isset($inputs['description'])) {
                $profile->description = $inputs['description'];
                $profile_edit_flag = true;
            }
            if (isset($inputs['icon']) && $request->file('icon')){
                $photo = $request->file('icon');
                $img_file_name = now()->format('YmdHisu').CRC32($user->show_name).'.png';
                $path = $photo->storeAs('public/photos', $img_file_name);
                $imageManager = ImageManager::gd();
                $img = $imageManager->read($photo);
                $img->scaleDown(width: 200)//アスペクト比を維持
                    ->save(storage_path('app/public/profile/' . $img_file_name ) );
                $profile->icon = $img_file_name;
                $profile_edit_flag = true;
            }
            // メール(認証はリセットする)            
            if(isset($inputs['email'])){
                $user->email = $inputs['email'];
                $user->email_verified_at = null;
                $user_edit_flag = true;
                // メール認証用URLを送信する
                // ............
            }
            $profile->user_id = $user->id; // 関係を確保
            if($user_edit_flag){ $user->save(); }
            if($profile_edit_flag){ $profile->save(); }
            DB::commit();
            return ['res' => 0];

        } catch (\Exception $e) {
            DB::rollback();
            return['res' => 1, 'errors' => $e, 'e' => $error, 'user' => $user, 'profile' => $profile];
        }
    }

    /**
     * 文献・記録・写真・標本に user_id が残っていれば削除不可（ソフト削除済み行も含む）
     *
     * @return list<string>
     */
    private function contentDependencyLabelsForUser(int $userId): array
    {
        $defs = [
            [Literature::class, '文献（literatures）'],
            [Record::class, '観察記録（records）'],
            [Photo::class, '写真（photos）'],
            [Specimen::class, '標本（specimens）'],
        ];

        $labels = [];
        foreach ($defs as [$class, $label]) {
            $q = $class::query()->where('user_id', $userId);
            if (in_array(SoftDeletes::class, class_uses_recursive($class), true)) {
                $q->withTrashed();
            }
            if ($q->exists()) {
                $labels[] = $label;
            }
        }

        return $labels;
    }

    /**
     * 管理画面：ユーザ削除（JSON）
     */
    public function adminDestroyUser(string $id, Request $request)
    {
        if (! ctype_digit((string) $id)) {
            return response()->json(['res' => 1, 'errors' => 'Invalid user id']);
        }

        $actor = Auth::check() ? User::with('roles')->find(Auth::id()) : null;
        if (! $actor || ! $actor->isAdmin()) {
            return response()->json(['res' => 1, 'errors' => 'Forbidden'], 403);
        }

        if ((int) $id === (int) Auth::id()) {
            return response()->json(['res' => 1, 'errors' => 'You cannot delete your own account.']);
        }

        $user = User::with('roles')->find($id);
        if (! $user) {
            return response()->json(['res' => 1, 'errors' => 'User not found']);
        }

        if ($user->isAdmin()) {
            $otherAdmins = User::where('id', '!=', $user->id)
                ->whereHas('roles', function ($q) {
                    $q->where('name', 'Administrator');
                })
                ->count();
            if ($otherAdmins < 1) {
                return response()->json(['res' => 1, 'errors' => 'Cannot delete the last administrator.']);
            }
        }

        $blockedLabels = $this->contentDependencyLabelsForUser((int) $id);
        if ($blockedLabels !== []) {
            return response()->json([
                'res' => 1,
                'code' => 'in_use',
                'message' => '次のコンテンツで使用されているため削除できません。',
                'labels' => $blockedLabels,
            ]);
        }

        DB::beginTransaction();

        try {
            if ($user->profile) {
                $user->profile->delete();
            }
            $user->roles()->detach();
            $user->user_login_logs()->delete();
            $user->delete();

            DB::commit();

            return response()->json(['res' => 0]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json(['res' => 1, 'errors' => $e->getMessage()]);
        }
    }

    /**
     * プロフィール（マイページ）からの自身のアカウント削除
     */
    public function destroyProfile(Request $request): RedirectResponse
    {
        $blockedLabels = $this->contentDependencyLabelsForUser((int) $request->user()->id);
        if ($blockedLabels !== []) {
            return redirect()->back()->withErrors(
                [
                    'password' => '次のコンテンツで使用中のためアカウントを削除できません：'.implode('、', $blockedLabels),
                ],
                'userDeletion'
            );
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);
        $user = $request->user();
        // これは不要かもしれない...　$user = $request->user();

        Auth::logout();
        try {
            $user->profile()->delete();
            $user->roles()->detach();
            $user->user_login_logs()->delete();
            $user->delete();
        } catch (\Exception $e) {
            dd($e->getMessage());
        }


        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * `destroy` で参照されるルート互換（route:cache／Resource／ホスト側の旧定義向け）。
     * DELETE …/admin/users/{id} が誤ってここに来ても管理者削除へ回し、パスワードは不要。
     * マイページからの削除は POST profile.destroy → {@see destroyProfile}（パスワード必須）。
     */
    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->isMethod('DELETE') && preg_match('#admin/users/(\d+)(?:/purge)?$#', $request->path(), $m)) {
            return $this->adminDestroyUser($m[1], $request);
        }

        return $this->destroyProfile($request);
    }

    /**     * 権限エリア
     * 
     */

    function assignRoleIfNotExists(User $user, string $roleName): void
    {
        $role = Role::where('name', $roleName)->first();

        if (!$role) {
            // ロールが存在しない場合はとりあえず何もしない cf. 例外を投げる
            return;
        }

        $exists = RoleUser::where('user_id', $user->id)
                        ->where('role_id', $role->id)
                        ->exists();

        if (!$exists) {
            RoleUser::create([
                'user_id' => $user->id,
                'role_id' => $role->id,
            ]);
        }
    }

}
