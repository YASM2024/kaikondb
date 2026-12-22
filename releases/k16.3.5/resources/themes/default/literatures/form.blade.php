<x-kaikon::app-layout>
    @slot('header')
    文献情報編集
    @endslot

    <style>
    /* プロジェクト名の高さをナビゲーションと同じにする */
    header h3 {  line-height: 3rem;}
    /* コンテナのカスタマイズ */
    @media (min-width: 768px) {  .container {    max-width: 736px;  }}
    /* アイコン（オンマウスで色づく） */
    .icon-literatures, .icon-species { box-sizing: border-box; border: 1px solid #ffffff; fill:#222222;}
    .icon-literatures:hover, .icon-species:hover { box-sizing: border-box; border: 1px solid #333399; color:#333399; fill:#333399;}
    .convey-icon-color{ fill: inherit;}
    .st0{ fill:inherit; } .st0:hover{ fill:#333399; }
    .custom-border{
        margin-top: -1px;
        margin-left: -1px;
        border: 1px solid black;
    }

    /** textarea 高さ可変対応 */
    .FlexTextarea {
      position: relative;
      font-size: 1rem;
      line-height: 1.8;
    }

    .FlexTextarea__dummy {
      overflow: hidden;
      visibility: hidden;
      box-sizing: border-box;
      padding: 5px 15px;
      min-height: 120px;
      white-space: pre-wrap;
      word-wrap: break-word;
      overflow-wrap: break-word;
      border: 1px solid;
    }

    .FlexTextarea__textarea {
      position: absolute;
      top: 0;
      left: 0;
      box-sizing: border-box;
      padding: 5px 15px;
      width: 100%;
      height: 100%;
      background-color: #ffffff;
      border: 1px solid #b6c3c6;
      border-radius: 4px;
      color: inherit;
      font: inherit;
      letter-spacing: inherit;
      resize: none;
    }
    .FlexTextarea__textarea:focus {
      box-shadow: 0 0 0 4px rgba(35, 167, 195, 0.3);
      outline: 0;
    }
    .literature-order-tag .btn-close {
      font-size: 0.55em;
      opacity: 0.85;
    }
    #order-selected-tags {
      min-height: 1.75rem;
    }
    </style>


    <div class="container mt-4 py-2">
      <h4 class="my-3 px-0 mx-2">
      @if( $action_type ==='create' )
      文献情報追加
      @elseif( $action_type ==='edit' )
      文献情報編集
      @elseif( $action_type ==='delete' )
      文献情報削除
      @endif
      </h4>
      <form action="" method="post" id="main">
        @csrf
        <input class="d-none" type="text" name="id" value="{{ @$literature->id }}">
        <input class="d-none" type="text" name="entered" value="1">
        <input name="random_id" value="{{ @$literature->random_id }}" class="d-none">
        @php
            $authorEnOpen = filled(old('author_en', @$literature->author_en));
            $titleEnOpen = filled(old('title_en', @$literature->title_en));
        @endphp
        <div class="row mb-0">
          <label for="author" class="col-sm-3 custom-border col-form-label text-danger d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-1">
              <span>著者</span>
              <button type="button"
                      data-literature-en-toggle
                      data-bs-toggle="collapse"
                      data-bs-target="#author_en_collapse"
                      aria-expanded="{{ $authorEnOpen ? 'true' : 'false' }}"
                      aria-controls="author_en_collapse"
                      data-label-show="英語表記を入力"
                      data-label-hide="英語表記を隠す"
                      class="btn btn-sm btn-outline-secondary {{ $authorEnOpen ? '' : 'collapsed' }}">
                  {{ $authorEnOpen ? '英語表記を隠す' : '英語表記を入力' }}
              </button>
          </label>
          <div class="col-sm-9 custom-border col-form-label"><input type="text" name="author" class="form-control
          @if($errors->first('author'))
          bg-danger bg-opacity-25
          @endif
          " value="{{ old('author', @$literature->author) }}"></div>
        </div>


        <div id="author_en_collapse" class="row mb-0 collapse {{ $authorEnOpen ? 'show' : '' }}">
          <label for="author_en" class="col-sm-3 custom-border col-form-label">著者（英語）</label>
          <div class="col-sm-9 custom-border col-form-label"><input type="text" name="author_en" id="author_en" class="form-control
          @if($errors->first('author_en'))
          bg-danger bg-opacity-25
          @endif
          " value="{{ old('author_en', @$literature->author_en) }}"></div>
        </div>

        <div class="row mb-0">
          <label for="year" class="col-sm-3 custom-border col-form-label text-danger">発行年</label>
          <div class="col-sm-9 custom-border col-form-label"><input type="text" id="year" name="year" required
          inputmode="numeric" maxlength="4" pattern="[0-9]{4}" title="半角数字4桁で入力してください" class="form-control
          @if($errors->first('year'))
          bg-danger bg-opacity-25
          @endif
          " value="{{ old('year', @$literature->year) }}"></div>
        </div>

        <div class="row mb-0">
          <label for="title" class="col-sm-3 custom-border col-form-label text-danger d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-1">
              <span>表題</span>
              <button type="button"
                      data-literature-en-toggle
                      data-bs-toggle="collapse"
                      data-bs-target="#title_en_collapse"
                      aria-expanded="{{ $titleEnOpen ? 'true' : 'false' }}"
                      aria-controls="title_en_collapse"
                      data-label-show="英語表記を入力"
                      data-label-hide="英語表記を隠す"
                      class="btn btn-sm btn-outline-secondary {{ $titleEnOpen ? '' : 'collapsed' }}">
                  {{ $titleEnOpen ? '英語表記を隠す' : '英語表記を入力' }}
              </button>
          </label>
          <div class="col-sm-9 custom-border col-form-label">
            <div class="FlexTextarea">
              <div class="FlexTextarea__dummy" aria-hidden="true"></div>
              <textarea name="title" id="FlexTextarea_1" class="FlexTextarea__textarea overflow-hidden form-control
              @if($errors->first('title'))
              bg-danger bg-opacity-25
              @endif
              " >{{ old('title', @$literature->title) }}</textarea>
            </div>
          </div>
        </div>

        <div id="title_en_collapse" class="row mb-0 collapse {{ $titleEnOpen ? 'show' : '' }}">
          <label for="title_en" class="col-sm-3 custom-border col-form-label">表題（英語）</label>
          <div class="col-sm-9 custom-border col-form-label">
            <div class="FlexTextarea">
              <div class="FlexTextarea__dummy" aria-hidden="true"></div>
              <textarea name="title_en" id="title_en" class="FlexTextarea__textarea overflow-hidden form-control
              @if($errors->first('title_en'))
              bg-danger bg-opacity-25
              @endif
              " >{{ old('title_en', @$literature->title_en) }}</textarea>
            </div>
          </div>
        </div>

        <div class="row mb-0">
          <label for="language_id" class="col-sm-3 custom-border col-form-label text-danger">言語</label>
          <div class="col-sm-9 custom-border col-form-label">
            <select class="form-select
            @if($errors->first('language_id'))
            bg-danger bg-opacity-25
            @endif
            " id="language_id" name="language_id">
              @foreach ($languageOptions ?? [] as $value => $label)
              <option value="{{ $value }}"
              @if((int) old('language_id', @$literature->language_id ?? 1) === (int) $value)
              selected
              @endif
              >{{ $label }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="row mb-0">
          <label for="journal" class="col-sm-3 custom-border col-form-label text-danger">雑誌名</label>
          <div class="col-sm-9 custom-border col-form-label">
            <select class="form-select
            @if($errors->first('journal_code'))
            bg-danger bg-opacity-25
            @endif
            " id="exampleFormSelect1" name="journal_code">
              <option value="" class="placeholder">雑誌名を選択</option>
              @foreach($journals as $journal)
              <option value="{{$journal->journal_code}}"
              @if( old('journal_code', @$literature->journal_code) == $journal->journal_code )
              selected
              @endif
              >{{$journal->journal_name_ja}}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="row mb-0">
          <label for="publisher" class="col-sm-3 custom-border col-form-label">出版者</label>
          <div class="col-sm-9 custom-border col-form-label"><input name="publisher" type="text" class="form-control
          @if($errors->first('publisher'))
          bg-danger bg-opacity-25
          @endif
          " value="{{ old('publisher', @$literature->publisher) }}">{{$errors->first('publisher')}}</div>
        </div>
      
        <div class="row mb-0">
          <label for="vol_no" class="col-sm-3 custom-border col-form-label">巻号数</label>
          <div class="col-sm-9 custom-border col-form-label"><input name="vol_no" type="text" class="form-control" value="{{ old('vol_no', @$literature->vol_no) }}"></div>
        </div>

        <div class="row mb-0">
          <label for="page" class="col-sm-3 custom-border col-form-label">頁数</label>
          <div class="col-sm-9 custom-border col-form-label"><input name="page" type="text" class="form-control" value="{{ old('page', @$literature->page) }}"></div>
        </div>

        @if($action_type === 'edit' && ($canEditLiteratureTags ?? false) && isset($tags))
        <div class="row mb-0">
          <label for="literature-tags" class="col-sm-3 custom-border col-form-label">担当タグ</label>
          <div class="col-sm-9 custom-border col-form-label" id="literature-tags">
            @forelse($tags as $tag)
            <div class="form-check form-check-inline">
              <input class="form-check-input cursor-pointer"
                     type="checkbox"
                     name="tags[]"
                     id="literature-tag-{{ $tag->id }}"
                     value="{{ $tag->id }}"
                     @checked(in_array((int) $tag->id, $selectedTagIds ?? [], true))>
              <label class="form-check-label cursor-pointer" for="literature-tag-{{ $tag->id }}">{{ $tag->name }}</label>
            </div>
            @empty
            <span class="text-muted small">設定可能なタグがありません。</span>
            @endforelse
            @if($errors->has('tags'))
            <div class="text-danger small">{{ $errors->first('tags') }}</div>
            @endif
          </div>
        </div>
        @endif

        <div class="row mb-0">
          <label for="order-picker" class="col-sm-3 custom-border col-form-label">対象の目</label>
          <div class="col-sm-9 custom-border col-form-label">
            <select id="order-picker" class="form-select mb-2" aria-describedby="order-picker-help order-picker-error">
              <option value="">目を選んで追加…</option>
              @foreach ($orders ?? [] as $order)
              <option value="{{ $order->id }}">{{ $order->order_ja }}（{{ $order->order }}）</option>
              @endforeach
            </select>
            <div id="order-picker-help" class="form-text mb-2">複数選択できます。追加した目は下のタグから削除できます。</div>
            <div id="order-selected-tags" class="d-flex flex-wrap gap-2 mb-2"></div>
            <div id="order-hidden-inputs"></div>
            <div id="order-picker-error" class="text-danger small d-none">対象の目を1つ以上選択してください。</div>
            @if($errors->has('order_ids_array'))
            <div class="text-danger small">{{ $errors->first('order_ids_array') }}</div>
            @endif
          </div>
        </div>
      
        <div class="row mb-0">
          <label for="link" class="col-sm-3 custom-border col-form-label">リンク</label>
          <div class="col-sm-9 custom-border col-form-label"><input name="link" type="text" class="form-control
          @if($errors->first('link'))
          bg-danger bg-opacity-25
          @endif
          " value="{{ old('link', @$literature->link) }}"></div>
        </div>

        <div class="row mb-0">
          <label for="comment" class="col-sm-3 custom-border col-form-label">コメント</label>
          <div class="col-sm-9 custom-border col-form-label">
            <div class="FlexTextarea">
              <div class="FlexTextarea__dummy" aria-hidden="true"></div>
              <textarea name="comment" id="FlexTextarea_2" class="FlexTextarea__textarea overflow-hidden form-control
              @if($errors->first('comment'))
              bg-danger bg-opacity-25
              @endif
              " >{{ old('comment', @$literature->comment) }}</textarea>
            </div>
          </div>
        </div>

        <div class="row mb-0">
          <label for="memo1" class="col-sm-3 custom-border col-form-label">備考</label>
          <div class="col-sm-9 custom-border col-form-label">
            <div class="FlexTextarea">
              <div class="FlexTextarea__dummy" aria-hidden="true"></div>
              <textarea name="memo1" id="FlexTextarea_3" class="FlexTextarea__textarea overflow-hidden form-control
              @if($errors->first('memo1'))
              bg-danger bg-opacity-25
              @endif
              " >{{ old('memo1', @$literature->memo1) }}</textarea>
            </div>
          </div>
        </div>
      </form>
        @if( $action_type ==='edit' || $action_type ==='delete')
        <div class="row mb-0">
          <label for="documents" class="col-sm-3 custom-border col-form-label">文献</label>
          <div class="col-sm-9 custom-border col-form-label" id="documents">
            @foreach($documents as $item)
            <div class="m-2" data-document-row>
              <a href="../documents/{{ $item->file_name }}" target="_blank" rel="noopener"><span class="badge bg-danger me-2">PDF</span></a>
              <input class="document_name_input" data-docid="{{$item->id}}" name="document_name" type="text" value="{{$item->display_title}}"></input>
              <button type="button" class="btn btn-link p-0 me-3"
                data-document-delete-url="{{ route('document.delete', ['file_name' => $item->file_name]) }}"
                data-filename="{{ $item->file_name }}">削除</button>
            </div>
            @endforeach
            <iframe id="iframe" name="iframe" class="d-none"></iframe>
            <form id="file_upload_form" class="d-inline ms-3" method="post" enctype="multipart/form-data"
              data-upload-url="{{ route('document.upload', ['id' => $literature->random_id]) }}">
              @csrf
              <input type="hidden" name="literature_id" value="{{ $literature->id }}">
              <label for="document_file" class="ms-1 me-2" style="cursor: pointer;">
                <i class="bi bi-cloud-arrow-up" style="font-size: 2.4em" aria-hidden="true"></i>
                <span class="visually-hidden">文献PDFをアップロード</span>
              </label>
              <input type="file" id="document_file" name="document_file" form="file_upload_form" class="visually-hidden">
            </form>
          </div>
        </div>
        @endif
        <br>

      <div class="center-button">
        <button class="btn btn-primary" form="main" type="submit">確認</button>
      </div>

    </div>
  

    @slot('scripts')
    <script type="application/json" id="literature-form-config">@json($formConfig ?? ['orders' => [], 'selectedOrderIds' => []])</script>
    <script type="module" src="{{ \App\Support\Distribution::url('js/components/literatures/form.js') }}"></script>
    <script>
      @include('kaikon::literatures.year-input', ['fieldId' => 'year'])
    @if( $action_type ==='edit')
    const docEditUrl = '{{route("document.edit", ["id" => $literature->random_id])}}';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const documentNameInputs = document.querySelectorAll('.document_name_input');
    documentNameInputs.forEach(documentNameInput => {
        let documentId = documentNameInput.dataset.docid;
        documentNameInput.addEventListener("blur", (event) => {
            let documentName = documentNameInput.value; // ここで再度取得
            if(documentName.length){
                let data = { document_id: documentId, document_name: documentName };
                fetch(docEditUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(data),
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                })
                .catch((error) => {
                    console.error('Error:', error);
                    alert('An error occurred');
                });
            }
        });
    });
    const file_upload_form = document.getElementById('file_upload_form');
    const documentFileInput = document.getElementById('document_file');
    const documentUploadUrl = file_upload_form.dataset.uploadUrl;
    documentFileInput.addEventListener("change", async () => {
        if (!documentFileInput.files.length) {
            return;
        }
        const formData = new FormData(file_upload_form);
        try {
            const response = await fetch(documentUploadUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
            });
            let data = {};
            try {
                data = await response.json();
            } catch (parseError) {
                console.error('Upload response was not JSON:', parseError);
                alert('アップロードに失敗しました。（サーバー応答が不正です）');
                return;
            }
            if (response.ok && data.result) {
                alert(
                    (data.message || 'アップロードが完了しました。')
                    + (data.document_id ? `\n文献ID: ${data.literature_id}, 文献ファイルID: ${data.document_id}` : '')
                );
                location.reload();
                return;
            }
            const validationMessage = data.errors?.document_file?.[0];
            alert(validationMessage || data.message || 'アップロードに失敗しました。');
        } catch (error) {
            console.error('Error:', error);
            alert('アップロードに失敗しました。');
        } finally {
            documentFileInput.value = '';
        }
    });
    @endif

    document.querySelectorAll('[data-document-delete-url]').forEach(button => {
        button.addEventListener('click', async () => {
            if (!confirm(button.dataset.filename + '：本当に削除してよいですか？削除すると元に戻せません。')) {
                return;
            }

            button.disabled = true;
            try {
                const response = await fetch(button.dataset.documentDeleteUrl, {
                    method: 'DELETE',
                    redirect: 'error',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                });

                if (!response.ok) {
                    throw new Error('PDF deletion failed');
                }

                button.closest('[data-document-row]').remove();
                alert('削除完了しました。');
            } catch {
                button.disabled = false;
                alert('PDFを削除できませんでした。');
            }
        });
    });

    </script>
    @endslot
</x-kaikon::app-layout>
