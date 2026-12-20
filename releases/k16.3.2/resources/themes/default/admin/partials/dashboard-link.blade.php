@if (request()->routeIs(
    'literature.create', 'specimen.create', 'record.create',
    'admin.literatures.io', 'photos.admin',
    'taxon.order', 'municipalityMaster', 'journalMaster', 'landmarkMaster',
    'expanded_page.index', 'admin.showUsers',
    'admin.history.*', 'admin.statistics.*'
))
    <div class="container pt-4 pt-sm-5 mb-4">
        <a href="{{ route('dashboard') }}">&larr; 管理者メニューへ戻る</a>
    </div>
@endif
