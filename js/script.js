const tombolCari = document.querySelector('#search button[name="cari"]');
const formControl = document.querySelector('#search input[name="keyword"]');
const tabelContainer = document.querySelector('#tabel-container');

if (tombolCari) {
    tombolCari.style.display = 'none';
}

if (formControl && tabelContainer) {
    formControl.addEventListener('keyup', function () {
        const keyword = encodeURIComponent(formControl.value);
        fetch('ajax/ajax_cari.php?keyword=' + keyword)
            .then((response) => {
                if (!response.ok) {
                    throw new Error('Gagal memuat hasil pencarian');
                }
                return response.text();
            })
            .then((html) => {
                tabelContainer.innerHTML = html;
            })
            .catch((err) => {
                console.error(err);
            });
    });
}
