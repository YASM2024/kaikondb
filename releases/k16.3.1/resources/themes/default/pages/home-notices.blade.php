@php
  $english = app()->getLocale() === 'en';
  $notices = \App\Models\ExpandedPage::where('page_type', 'notice')
      ->where('open', 1)
      ->orderBy('seq')->orderBy('id')
      ->get(['route_name', 'title', 'title_en', 'summary', 'summary_en', 'notice_category']);
@endphp
<style>
  .home-notices {
    width: min(960px, 91%);
    margin: 36px auto 44px;
    padding: 0;
    color: #222c30;
    line-height: 1.6;
    overflow-wrap: anywhere;
  }
  .home-notices h2 { margin: 0 0 18px; font-size: 25px; font-weight: 700; }
  .home-notices svg { vertical-align: -4px; color: #216849; margin-right: 10px; }
  .home-notices article { padding: 14px 0; display: grid; grid-template-columns: 10rem 1fr; gap: 8px 16px; align-items: start; }
  .home-notices .notice-badge { padding: 4px 8px; border-radius: 5px; background: #edf0f2; color: #45515b; font-size: 14px; font-weight: 600; text-align: center; }
  .home-notices .notice-important { background: #b62f32; color: white; }
  .home-notices .notice-system { background: #e6f1fa; color: #205d88; }
  .home-notices article h3, .home-notices article p { display: inline; }
  .home-notices article p::before { content: " — "; color: #71817c; }
  .home-notices article + article { border-top: 1px solid #dce3df; }
  .home-notices h3 { margin: 0; font-size: 18px; line-height: 1.5; font-weight: 600; }
  .home-notices h3 a { color: #14633e; text-decoration: underline; text-underline-offset: 4px; }
  .home-notices h3 a:hover { color: #083d25; }
  .home-notices p { margin: 6px 0 0; color: #424e51; font-size: 15px; white-space: pre-line; }
  @media (max-width: 760px) {
    .home-notices { margin: 24px auto; --notice-padding: 12px; }
    .home-notices h2 { font-size: 21px; }
    .home-notices article { grid-template-columns: 1fr; }
    .home-notices .notice-badge { justify-self: start; }
    .home-notices h3 { font-size: 17px; }
  }
</style>
<section class="home-notices" aria-labelledby="home-notices-heading">
  <h2 id="home-notices-heading">
    <svg aria-hidden="true" width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M3 18h18l-2-4V9a7 7 0 0 0-14 0v5zM10 21q2 2 4 0"/></svg>{{ __('home_notices.heading') }}
  </h2>
  @forelse ($notices as $notice)
    @php
      $category = $notice->notice_category ?? 'other';
      $title = $english && filled($notice->title_en) ? $notice->title_en : $notice->title;
      $summary = $english && filled($notice->summary_en) ? $notice->summary_en : $notice->summary;
    @endphp
    <article>
      <span class="notice-badge notice-{{ $category }}">{{ __('home_notices.'.$category) }}</span>
      <div>
        <h3><a href="{{ route('expanded_page', ['route_name' => $notice->route_name]) }}">{{ $title }}</a></h3>
        @if (filled($summary))
          <p>{{ $summary }}</p>
        @endif
      </div>
    </article>
  @empty
    <p>{{ __('home_notices.empty') }}</p>
  @endforelse
</section>
