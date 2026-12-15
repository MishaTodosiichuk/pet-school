$(document).ready(function () {
    $('.summernote').summernote({
        height: 300,
        lang: 'uk-UA',
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link', 'picture', 'video']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ]
    });

    bsCustomFileInput.init();

    // Прев'ю обраних, але ще не завантажених зображень.
    $('.preview-trigger').on('change', function (e) {
        let container = $($(this).data('preview-container'));
        let files = e.target.files;

        $.each(files, function (i, file) {
            let reader = new FileReader();
            reader.onload = function (event) {
                let template = `
                <div class="col-md-2 col-sm-4 mb-2 new-image-preview">
                    <div class="position-relative">
                        <img src="${event.target.result}" alt="" class="img-thumbnail img-preview">
                        <button type="button" class="btn btn-danger btn-sm position-absolute img-preview-remove" onclick="this.parentElement.parentElement.remove()">
                            &times;
                        </button>
                    </div>
                </div>`;
                container.append(template);
            };
            reader.readAsDataURL(file);
        });
    });
});
