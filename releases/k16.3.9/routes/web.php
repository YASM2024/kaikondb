<?php

use App\Http\Controllers\RecordController; 
use App\Http\Controllers\PhotoController; 
use App\Http\Controllers\ExpandedPageController; 
use App\Http\Controllers\LiteratureController; 
use App\Http\Controllers\SpecimenController; 
use App\Http\Controllers\RecordedSpeciesController; 
use App\Http\Controllers\SpeciesController; 
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\TaxonController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\HomeController; 
use App\Http\Controllers\UserController; 
use App\Http\Controllers\MunicipalityController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\ConfigController;
use App\Http\Controllers\LandmarkController;
use App\Http\Controllers\LiteratureIoController;
use App\Http\Controllers\SectionMaintenanceController;

use Illuminate\Support\Facades\Route;



Route::group(['middleware' => ['web']], function () {

    ////////////////////////////////////////// Anonymous //////////////////////////////////////////

    // ====================================== 言語対応 ======================================
    Route::get('/lang/{lang}', function ($lang) {
        $availableLang = ['en', 'ja'];
        if (!in_array($lang, $availableLang)) { $lang = config('app.locale'); }
        session(['locale' => $lang]);
        return redirect()->back();
    })->name('lang.switch');

    // ====================================== 利用同意 ======================================
    Route::post('/agree', [HomeController::class,'agree'])->name('agree');

    // ====================================== トップメニュー ======================================
    Route::get('/', [HomeController::class,'showTopMenu'])->name('home');
    Route::get('/chart', [HomeController::class,'showChart'])->name('chart');


    // ====================================== Static Page ======================================
    // ====================================== メインコンテンツ ======================================
    if(config('kaikon.LITERATURES')==1){
        Route::middleware('sectionAvailable:literatures')->group(function () {
            // 文献検索
            Route::get('/literatures', [LiteratureController::class, 'showSearchMenu'])->name('literatures');
            Route::middleware('throttle:60,1')->group(function () {
                Route::get('/literatures/search',[LiteratureController::class,'search']);
                Route::get('/literatures/{id}/show',[LiteratureController::class,'show']);
                Route::get('/literatures/{id}/species',[LiteratureController::class,'showSpecies']);
            });
        });
    }

    if(config('kaikon.SPECIMENS')==1){
        Route::middleware('sectionAvailable:specimens')->group(function () {
            // 標本検索
            Route::get('/specimens', [SpecimenController::class, 'showSearchMenu'])->name('specimens');
            Route::middleware('throttle:60,1')->group(function () {
                Route::get('/specimens/search',[SpecimenController::class,'index']);
                Route::get('/specimens/{id}',[SpecimenController::class,'show'])->whereNumber('id');
            });
        });
    }

    if(config('kaikon.INVENTORY')==1){
        Route::middleware('sectionAvailable:inventory')->group(function () {
            // 種検索
            Route::get('/species',[RecordedSpeciesController::class, 'showSearchMenu'])->name('species');
            Route::middleware('throttle:60,1')->group(function () {
                Route::get('/species/search',[RecordedSpeciesController::class,'search']);
                Route::get('/species/{id}/show',[RecordedSpeciesController::class,'show']);
                Route::get('/summary',[RecordedSpeciesController::class,'downloadSummary']);
                Route::get('/records/search',[RecordController::class,'search']);
                Route::get('/records/{id}/show',[RecordController::class,'show']);
                Route::get('/landmarks', [LandmarkController::class, 'index']);
                Route::get('/upper-taxa',[TaxonController::class, 'upperTaxa'])->name('upper-taxa');
            });
        });
    }

    if(config('kaikon.PHOTOS')==1){
        Route::middleware('sectionAvailable:photos')->group(function () {
            // フォトギャラリー
            Route::get('/photos', [PhotoController::class, 'showSearchMenu'])->name('photos');
            Route::middleware('throttle:60,1')->group(function () {
                Route::get('/photos/search',[PhotoController::class,'search']);
            });
            Route::middleware('throttle:60,1')->group(function () {
                Route::get('/photos/{id}/show',[PhotoController::class,'show'])->name('photo.show');
                Route::get('/photos/media/{filename}', [PhotoController::class, 'media'])
                    ->where('filename', '[A-Za-z0-9._-]+')
                    ->name('photos.media');
                Route::get('/users/{id}',[UserController::class,'showOpenProfile'])->name('showOpenProfile');
            });
        });
    }


    // ====================================== Expanded Page ======================================
    // ====================================== サイト情報ほか ======================================

    // 汎用ページ ( ご協力のお願い / プロジェクト説明 / 管理人 / 県地図 )
    Route::get('/expanded/{route_name}', [ExpandedPageController::class,'show'])->name('expanded_page');




    ////////////////////////////////////////// Authenticated User //////////////////////////////////////////

    require __DIR__.'/auth.php';

    Route::middleware('auth')->group(function () {

        // プロフィール
        Route::get('/mypage/profile', [UserController::class, 'showProfile'])->name('profile.edit');
        Route::post('/mypage/profile', [UserController::class, 'updateProfile'])->name('profile.update');
        Route::post('/mypage/profile/delete', [UserController::class, 'destroyProfile'])->name('profile.destroy');

    });

    ////////////////////////////////////////// Authenticated & EmailVerified User //////////////////////////////////////////
    Route::middleware(['auth', 'verified'])->group(function () {

        // ====================================== メニュー一覧 ======================================
        Route::get('/dashboard', function () { return view('kaikon::pages.dashboard'); })->name('dashboard');


        ////////////////////////////////////////// User //////////////////////////////////////////

        Route::middleware('isUser')->group(function () {

            if(config('kaikon.PHOTOS')==1){
                Route::middleware('sectionAvailable:photos')->group(function () {
                    Route::middleware('throttle:10,1')->group(function () {
                        Route::post('/photos/create',[PhotoController::class,'create']);
                    });
                    // 写真編集
                    // Route::get('/photos/create',[PhotoController::class,'showCreate'])->name('photos/create');
                    Route::post('/photos/edit',[PhotoController::class,'edit']);
                    Route::post('/photos/delete',[PhotoController::class,'delete']);
                    Route::get('/photos/download',[PhotoController::class,'download']);
                });
            }
        });


        ////////////////////////////////////////// Moderator //////////////////////////////////////////

        Route::middleware('isModerator')->group(function () {
        
            if(config('kaikon.LITERATURES')==1){
                Route::middleware('sectionAvailable:literatures')->group(function () {
                    // ------------------- 文献編集 -------------------
                    Route::get('/literatures/import',[LiteratureController::class,'showImport'])->name('literature.import');
                    Route::post('/literatures/import',[LiteratureController::class,'import']);
                    Route::get('/literatures/download',[LiteratureController::class,'download']);
                    Route::get('/literatures/create',[LiteratureController::class,'showCreate'])->name('literature.create');
                    Route::post('/literatures/create',[LiteratureController::class,'create']);
                    Route::get('/literatures/{id}/edit',[LiteratureController::class,'showEdit']);
                    Route::post('/literatures/{id}/edit',[LiteratureController::class,'edit']);
                    Route::get('/literatures/{id}/delete',[LiteratureController::class,'showDelete']);
                    Route::post('/literatures/{id}/delete',[LiteratureController::class,'delete']);

                    Route::get('/literatures/{id}/documents/',[DocumentController::class,'show']);
                    Route::post('/literatures/{id}/documents/',[DocumentController::class,'edit'])->name('document.edit');
                    Route::post('/literatures/{id}/documents/upload',[DocumentController::class,'upload'])->name('document.upload');
                    Route::get('/literatures/documents/{document_id}',[DocumentController::class,'open'])->name('document.open');
                    Route::delete('/literatures/documents/{file_name}/delete',[DocumentController::class,'delete'])->name('document.delete');

                    Route::get('/admin/literatures/io', [LiteratureIoController::class, 'index'])
                        ->name('admin.literatures.io');
                    Route::get('/admin/literatures/export', [LiteratureIoController::class, 'export'])
                        ->name('admin.literatures.export');
                    Route::get('/admin/literatures/import-format', [LiteratureIoController::class, 'importFormat'])
                        ->name('admin.literatures.import-format');
                    Route::post('/admin/literatures/import', [LiteratureIoController::class, 'import'])
                        ->name('admin.literatures.import');
                    Route::post('/admin/literatures/check', [LiteratureIoController::class, 'check'])
                        ->name('admin.literatures.check');
                });
            }
        
            if(config('kaikon.INVENTORY')==1){
                Route::middleware('sectionAvailable:inventory')->group(function () {
                    // ------------------- 記録編集 -------------------
                    Route::get('/records/{literature_species}/edit',[RecordController::class,'showEdit']);
                    Route::post('/records/{literature_species}/edit',[RecordController::class,'edit']);
                    Route::post('/records/{literature_species}/delete',[RecordController::class,'delete']);
                    Route::get('/records/import',[RecordController::class,'showImport'])->name('record.import');
                    Route::post('/records/import',[RecordController::class,'import']);
                    Route::get('/records/download',[RecordController::class,'download']);
                    Route::get('/records/create',[RecordController::class,'showCreate'])->name('record.create');
                    Route::post('/records/create',[RecordController::class,'create']);
                    Route::post('/records/complete',[RecordController::class,'complete']);
                });
            }

            if (config('kaikon.SPECIMENS')==1){
                Route::middleware('sectionAvailable:specimens')->group(function () {
                    // ------------------- 標本情報管理 -------------------
                    Route::get('/specimens/create', [SpecimenController::class,'showCreate'])->name('specimen.create');
                    Route::post('/specimens/create', [SpecimenController::class,'create']);
                });
            }

            if(config('kaikon.PHOTOS')==1){
                Route::middleware('sectionAvailable:photos')->group(function () {
                    // ------------------- 写真管理（承認・取下げ） ------------------- 
                    Route::get('/photos/admin', [PhotoController::class, 'admin'])->name('photos.admin');
                    Route::get('/photos/admin/entries', [PhotoController::class, 'adminEntries'])->name('photos.admin.entries');
                    Route::post('/photos/{id}/approve', [PhotoController::class, 'approve'])->name('photos.approve');
                    Route::post('/photos/{id}/unapprove', [PhotoController::class, 'unapprove'])->name('photos.unapprove');
                    Route::match(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
                        '/admin/photos', '\\'.\Illuminate\Routing\RedirectController::class)
                        ->defaults('destination', '/photos/admin')->defaults('status', 302);
                });
            }

            // ------------------- マスタ利用 -------------------
            Route::get('/master/order/show', [OrderController::class, 'showMaster'])->name('orderMaster');
            Route::get('/master/order/show_enabled', [OrderController::class, 'showMasterHaveSpecies']);
            Route::get('/master/family/show',[FamilyController::class,'showMaster'])->name('familyMaster');
            Route::get('/master/species/show',[SpeciesController::class,'showMaster'])->name('speciesMaster');
            Route::get('/master/municipality/show',[MunicipalityController::class,'showMaster'])->name('municipalityMaster');
            if(config('kaikon.INVENTORY')==1){
                Route::middleware('sectionAvailable:inventory')->group(function () {
                    Route::get('/master/landmark/show', [LandmarkController::class, 'showMaster'])->name('landmarkMaster');
                    Route::get('/master/landmarks', [LandmarkController::class, 'all']);
                });
            }
            Route::get('/master/journal/show',[JournalController::class,'showMaster'])->name('journalMaster');

        });


        ////////////////////////////////////////// Administrator //////////////////////////////////////////
        Route::middleware('canManageContent')->group(function () {
            Route::middleware('sectionAvailable:literatures')->group(function () {
                Route::get('/admin/history/literatures', [HistoryController::class, 'literatures'])->name('admin.history.literatures');
                Route::get('/admin/history/literatures/entries', [HistoryController::class, 'literaturesEntries'])->name('admin.history.literatures.entries');
            });
            Route::middleware('sectionAvailable:inventory')->group(function () {
                Route::get('/admin/history/records', [HistoryController::class, 'records'])->name('admin.history.records');
                Route::get('/admin/history/records/entries', [HistoryController::class, 'recordsEntries'])->name('admin.history.records.entries');
            });
            Route::middleware('sectionAvailable:specimens')->group(function () {
                Route::get('/admin/history/specimens', [HistoryController::class, 'specimens'])->name('admin.history.specimens');
                Route::get('/admin/history/specimens/entries', [HistoryController::class, 'specimensEntries'])->name('admin.history.specimens.entries');
            });
            Route::middleware('sectionAvailable:photos')->group(function () {
                Route::get('/admin/history/photos', [HistoryController::class, 'photos'])->name('admin.history.photos');
                Route::get('/admin/history/photos/entries', [HistoryController::class, 'photosEntries'])->name('admin.history.photos.entries');
            });
            Route::get('/admin/history/{type}', function (\Illuminate\Http\Request $request, string $type) {
                $route = match ($type) {
                    'literatures' => 'admin.history.literatures',
                    'records' => 'admin.history.records',
                    'specimens' => 'admin.history.specimens',
                    'photos' => 'admin.history.photos',
                    default => null,
                };

                if ($route === null) {
                    abort(404);
                }

                return redirect()->route($route, $request->query());
            })->whereIn('type', ['literatures', 'records', 'specimens', 'photos']);
            Route::get('/admin/history/{type}/entries', [HistoryController::class, 'entries'])->name('admin.history.entries');
            Route::middleware('sectionAvailable:inventory')->group(function () {
                Route::get('/admin/statistics/records', [StatisticsController::class, 'records'])->name('admin.statistics.records');
            });
            Route::middleware('sectionAvailable:literatures')->group(function () {
                Route::get('/admin/statistics/literatures', [StatisticsController::class, 'literatures'])->name('admin.statistics.literatures');
            });
            Route::middleware('sectionAvailable:photos')->group(function () {
                Route::get('/admin/statistics/photos', [StatisticsController::class, 'photos'])->name('admin.statistics.photos');
            });
            Route::middleware('sectionAvailable:specimens')->group(function () {
                Route::get('/admin/statistics/specimens', [StatisticsController::class, 'specimens'])->name('admin.statistics.specimens');
            });
            Route::match(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
                '/admin/statistics', '\\'.\Illuminate\Routing\RedirectController::class)
                ->defaults('destination', '/admin/statistics/literatures')->defaults('status', 302);


            if (config('kaikon.INVENTORY') == 1 && config('kaikon.PHOTOS') == 1) {
                Route::middleware('sectionAvailable:inventory')->group(function () {
                    Route::get('/species/photos/candidates', [RecordedSpeciesController::class, 'searchPhotoCandidates'])
                        ->name('species.photos.candidates');
                    Route::post('/species/{id}/photos', [RecordedSpeciesController::class, 'updatePhotos'])
                        ->name('species.photos.update');
                });
            }

            // ------------------- マスタ管理 -------------------

            // 分類マスタ参照(目/科/種)
            Route::get('/master/taxon/order', [TaxonController::class, 'showMaster'])->name('taxon.order');
            Route::get('/master/taxon/family',[FamilyController::class,'showEditMaster']);
            Route::get('/master/taxon/species',[SpeciesController::class,'showEditMaster']);
            Route::get('/master/taxon', function () { return redirect()->route('taxon.order'); });

            // 分類マスタアップロード(目/科/種)
            Route::post('/master/order/import',[OrderController::class,'importMaster']);
            Route::post('/master/family/import',[FamilyController::class,'importMaster']);
            Route::post('/master/species/import',[SpeciesController::class,'importMaster']);
            
            // 旧分類マスタ(目/科/種)
            // Route::get('/master/taxon_old', function(){ return view('kaikon::masters.taxon_old'); });
        
            Route::get('/master/order/download',[OrderController::class,'downloadMaster']);
            Route::post('/master/order/create', [OrderController::class, 'edit']);
            Route::post('/master/order/edit',[OrderController::class,'edit']);
            Route::post('/master/order/edit-status',[OrderController::class,'editStatus']);
                    
            Route::get('/master/family/download',[FamilyController::class,'downloadMaster']);
            Route::post('/master/family/create', [FamilyController::class, 'edit']);
            Route::post('/master/family/edit',[FamilyController::class,'edit']);
            Route::post('/master/family/edit-status',[FamilyController::class,'editStatus']);
            
            Route::get('/master/species/download',[SpeciesController::class,'downloadMaster']);
            Route::post('/master/species/create', [SpeciesController::class, 'edit']);
            Route::post('/master/species/edit',[SpeciesController::class,'edit']);
            Route::post('/master/species/edit-status',[SpeciesController::class,'editStatus']);
            
            // 市町村マスタ
            Route::get('/master/municipality/show/{id}',[MunicipalityController::class,'show'])->name('municiparity.show');
            Route::post('/master/municipality/create',[MunicipalityController::class,'create'])->name('municiparity.create');
            Route::post('/master/municipality/edit/{id}',[MunicipalityController::class,'edit'])->name('municiparity.edit');
            Route::post('/master/municipality/edit-status',[MunicipalityController::class,'editStatus'])->name('municiparity.editStatus');
            Route::get('/master/municipality/delete-screening/{id}',[MunicipalityController::class,'screeningDelete']);
            Route::post('/master/municipality/delete/{id}',[MunicipalityController::class,'delete'])->name('municiparity.delete');
            Route::get('/master/municipality/download',[MunicipalityController::class,'downloadMaster']);
            Route::post('/master/municipality/import',[MunicipalityController::class,'importMaster']);
        
            // 雑誌マスタ
            Route::get('/master/journal/show/{id}',[JournalController::class,'show'])->name('journal.show');
            Route::get('/master/journal/edit/{id}',[JournalController::class,'show'])->name('journal.edit.show');
            Route::post('/master/journal/create',[JournalController::class,'create'])->name('journal.create');
            Route::post('/master/journal/edit/{id}',[JournalController::class,'edit'])->name('journal.edit');
            Route::post('/master/journal/edit-status',[JournalController::class,'editStatus'])->name('journal.editStatus');
            Route::get('/master/journal/delete-screening/{id}',[JournalController::class,'screeningDelete']);
            Route::post('/master/journal/delete/{id}',[JournalController::class,'delete'])->name('journal.delete');
            Route::get('/master/journal/download',[JournalController::class,'downloadMaster']);
            Route::post('/master/journal/import',[JournalController::class,'importMaster']);
            Route::get('/master/journals',[JournalController::class,'all']);

            // 市町村マスタ（一覧API: Journalと同じ使い方）
            Route::get('/master/municipalities',[MunicipalityController::class,'all']);

            if (config('kaikon.INVENTORY') == 1) {
                Route::middleware('sectionAvailable:inventory')->group(function () {
                    Route::post('/master/landmark/create', [LandmarkController::class, 'create'])->name('landmark.create');
                    Route::post('/master/landmark/edit/{id}', [LandmarkController::class, 'edit'])->whereNumber('id')->name('landmark.edit');
                    Route::post('/master/landmark/delete/{id}', [LandmarkController::class, 'delete'])->whereNumber('id')->name('landmark.delete');
                });
            }
        
        });

        // ユーザーと権限の管理は Administrator 専用。
        Route::middleware('isAdministrator')->group(function () {
            Route::post('/admin/section-maintenance/release/inspect', [SectionMaintenanceController::class, 'inspectRelease'])
                ->middleware('throttle:5,1')->name('admin.release.inspect');
            Route::post('/admin/section-maintenance/release/apply', [SectionMaintenanceController::class, 'applyRelease'])
                ->middleware('throttle:5,1')->name('admin.release.apply');
                        
            Route::post('/admin/roles', [UserController::class, 'storeRole'])->name('admin.roles.store');
            Route::delete('/admin/roles/{role}', [UserController::class, 'deleteRole'])->name('admin.roles.delete');
            Route::post('/admin/tags/{tag?}', [UserController::class, 'saveTag'])->name('admin.tags.save');
            Route::delete('/admin/tags/{tag}', [UserController::class, 'deleteTag'])->name('admin.tags.delete');
            // ユーザ管理
            Route::get('/admin/users',[UserController::class,'showUsers'])->name('admin.showUsers');
            Route::post('/admin/users', [UserController::class, 'storeUser'])->name('admin.users.store');
            Route::get('/admin/users/{id}',[UserController::class,'show']);
            Route::post('/admin/users/{id}',[UserController::class,'update']);
            // パスを /users/{id} から分離（ホスト側の destroy ルートと衝突しないようにする）
            Route::delete('/admin/users/{id}/purge', [UserController::class, 'adminDestroyUser'])->name('admin.users.destroy');

        });
        
        Route::middleware('canManageContent')->group(function () {
            // ------------------- 運営情報管理 -------------------
        
            // 運営情報管理 
            Route::get('/admin/exp', [ExpandedPageController::class,'index'])->name('expanded_page.index');
            Route::get('/admin/exp/notices', [ExpandedPageController::class, 'notices'])->name('expanded_page.notices');
            Route::post('/admin/exp/notices', [ExpandedPageController::class, 'saveNotice'])->name('expanded_page.notices.save');
            Route::match(['get', 'post'], '/admin/exp/export', [ExpandedPageController::class,'export'])->name('expanded_page.export');
            Route::post('/admin/exp/import', [ExpandedPageController::class,'import'])->name('expanded_page.import');
            Route::get('/admin/exp/create', [ExpandedPageController::class,'showForm'])->name('expanded_page.showCreate');
            Route::post('/admin/exp/create', [ExpandedPageController::class,'create'])->name('expanded_page.create');
            Route::get('/admin/exp/{route_name}/edit', [ExpandedPageController::class,'showForm'])->name('expanded_page.showEdit');
            Route::get('/admin/exp/{route_name}/preview', [ExpandedPageController::class,'preview'])->name('expanded_page.preview');
            Route::post('/admin/exp/update', [ExpandedPageController::class,'update'])->name('expanded_page.update');
            Route::post('/admin/exp/delete', [ExpandedPageController::class,'delete'])->name('expanded_page.delete');

            // ------------------- システム管理 -------------------

            Route::get('/admin/phpinfo',function(){return phpinfo();});

            // 設定値一覧
            Route::get('/admin/config', [ConfigController::class, 'index'])->name('admin.config');
            Route::post('/admin/config/assets', [ConfigController::class, 'refreshAssets'])
                ->middleware('throttle:3,1')->name('admin.config.assets');

            // メンテナンス管理（アップデートと分野別メンテナンス）
            Route::get('/admin/section-maintenance', [SectionMaintenanceController::class, 'index'])
                ->name('admin.section_maintenance');
            Route::post('/admin/section-maintenance', [SectionMaintenanceController::class, 'update'])
                ->name('admin.section_maintenance.update');
        
            
        });

    });

});
