import { DOM, DOM_auth } from './dom.js';

export function addModalEventListeners(){

    if (window.isEventListenerSet) return;
    window.isEventListenerSet = true;

    // 写真モーダル関連
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))

    // 写真モーダル表示
    DOM.photoModal.addEventListener('show.bs.modal', (event) => {
        const button = event.relatedTarget;
        if (!button) return;
        const id = button.getAttribute('data-bs-whatever')
        
        let url=`${window.photoBaseUrl}/${id}/show`;
        fetch(url)
        .then((response) => {
            return response.json();
        })
        .then((json) => {
            DOM.ModalLabel.innerText = json.photo_title;
            DOM.viewDataPlace.innerText = json.place;
            DOM.viewDataDate.innerText = json.date;
            const profile = document.createElement('span');
            profile.id = 'openProfileBtn';
            profile.className = 'd-inline cursor-pointer';
            profile.dataset.bsTarget = '#profileModal';
            profile.dataset.bsWhatever = json.user_id;
            profile.dataset.bsToggle = 'modal';
            const icon = document.createElement('img');
            icon.src = './storage/profile/' + encodeURIComponent(json.icon || 'anonymousIcon.svg');
            icon.className = 'round img-fluid';
            icon.alt = '';
            icon.style.cssText = 'width:1.4em; height:1.4em; border-radius:50%;';
            const name = document.createElement('u');
            name.textContent = json.show_name;
            profile.append(icon, ' ', name);
            DOM.viewDataPhotographer.replaceChildren(profile);
            DOM.viewDataMemo.innerText = json.memo;

            DOM.viewDataPlace.setAttribute('value', json.place);
            DOM.viewDataDate.setAttribute('value', json.date);
            DOM.viewDataMemo.setAttribute('value', json.memo);
            DOM.photo_url.setAttribute('src', json.image_url || `./storage/photos/${json.url}`);
            DOM.photoModal.setAttribute('code', json.id);

            if(window.authenticated){
                const visible = ( json.user_id === window.userId );
                const editDeleteIcons = document.getElementById('editAndDelete');
                toggleVisibilityByUser(visible, editDeleteIcons);

                DOM_auth.editBtn.setAttribute( 'data-bs-whatever', json.id)
                DOM_auth.delBtn.setAttribute( 'data-bs-whatever', json.id)
                if( json.approved_at == null ){
                document.getElementById('closed').style.display = 'block';
                document.getElementById('opened').style.display = 'none'; 
                }else{
                document.getElementById('closed').style.display = 'none';
                document.getElementById('opened').style.display = 'block';
                }
            }

            // プロフィールの「戻る」ボタン設定
            document.getElementById('backBtn').setAttribute('data-bs-whatever', id);
        });
    });

    // 写真モーダル非表示
    DOM.photoModal.addEventListener('hidden.bs.modal', () => {
    DOM.ModalLabel.innerText = 'title';
    DOM.viewDataPlace.innerText = 'place';
    DOM.viewDataDate.innerText = 'date';
    DOM.viewDataPhotographer.textContent = 'photographer';
    DOM.viewDataMemo.innerText = 'memo';
    DOM.photo_url.setAttribute('src', window.waitImg || '../storage/img/wait.png');
    document.querySelectorAll('.view_data').forEach(function(ele){ele.removeAttribute('value')})
    DOM.photoModal.setAttribute('code','')
    })

}
export function toggleVisibilityByUser(visible, targetElement) {
    if (visible) {
        if (targetElement.classList.contains('d-none')) {
            targetElement.classList.remove('d-none');
        }
    } else {
        if (!targetElement.classList.contains('d-none')) {
            targetElement.classList.add('d-none');
        }
    }
}
export function handleImageFileChange() {
    if (!this.files.length) {
        return;
    }
    const file = this.files[0];
    const fr = new FileReader();
    const previewElement = document.getElementById('preview');
    previewElement.src = window.waitImg;
    fr.onload = function() {
    previewElement.src = this.result;
    }
    fr.readAsDataURL(file);
}
