@php
  $notices = collect(config('home_notices', []))
      ->whereInStrict('category', ['important', 'system', 'update'])
      ->sortByDesc('date')
      ->sortByDesc(fn ($notice) => $notice['category'] === 'important');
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
  .home-notices details { border-bottom: 1px solid #dce3df; }
  .home-notices summary {
    cursor: pointer;
    list-style: none;
    display: grid;
    grid-template-columns: 120px 132px 1fr 22px;
    align-items: center;
    gap: 16px;
    padding: 19px 20px;
    font-weight: 600;
  }
  .home-notices summary::-webkit-details-marker { display: none; }
  .home-notices summary::after { content: "＋"; font-size: 21px; font-weight: 400; }
  .home-notices [open] summary::after { content: "−"; }
  .home-notices summary:hover span { text-decoration: underline; text-underline-offset: 4px; }
  .home-notices time { font: 15px Arial, sans-serif; color: #53615f; letter-spacing: .04em; }
  .home-notices b {
    font-size: 13px;
    line-height: 1.4;
    padding: 5px 2px;
    text-align: center;
    background: #e6f1fa;
    color: #205d88;
    border-radius: 5px;
  }
  .home-notices .update b { background: #e3f3e9; color: #14633e; }
  .home-notices .important {
    background: #fff5f3;
    border: 1px solid #f2d2ca;
    border-left: 4px solid #b62f32;
    border-radius: 9px;
    color: #882528;
  }
  .home-notices .important summary { padding-left: 16px; }
  .home-notices .important b { background: #b62f32; color: white; }
  .home-notices p { margin: 0; color: #424e51; font-size: 15px; white-space: pre-line; }
  .home-notices details p { padding: 0 54px 20px 304px; }
  .home-notices .important p { padding-left: 300px; }
  @media (max-width: 760px) {
    .home-notices { margin: 24px auto; }
    .home-notices h2 { font-size: 21px; }
    .home-notices summary, .home-notices .important summary {
      grid-template-columns: auto 1fr 20px;
      gap: 9px 12px;
      padding: 16px 12px;
    }
    .home-notices b { width: min(122px, 100%); }
    .home-notices time { font-size: 13px; }
    .home-notices summary span { grid-column: 1/3; }
    .home-notices summary::after { grid-column: 3; grid-row: 1/3; }
    .home-notices details p, .home-notices .important p { padding: 0 12px 16px; }
  }
</style>
<section class="home-notices" aria-labelledby="home-notices-heading">
  <h2 id="home-notices-heading">
    <svg aria-hidden="true" width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M3 18h18l-2-4V9a7 7 0 0 0-14 0v5zM10 21q2 2 4 0"/></svg>{{ __('home_notices.heading') }}
  </h2>
  @forelse ($notices as $notice)
    @php
      $category = $notice['category'];
      $copy = $notice[app()->getLocale()] ?? $notice['ja'];
    @endphp
    <details class="{{ $category }}" @if ($category === 'important') open @endif>
      <summary>
        <time datetime="{{ $notice['date'] }}">{{ str_replace('-', '.', $notice['date']) }}</time>
        <b>{{ __('home_notices.'.$category) }}</b>
        <span>{{ $copy['title'] }}</span>
      </summary>
      <p>{{ $copy['body'] }}</p>
    </details>
  @empty
    <p>{{ __('home_notices.empty') }}</p>
  @endforelse
</section>
