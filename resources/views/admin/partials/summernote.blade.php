@once
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script>
    window.initializeAdminSummernote = window.initializeAdminSummernote || function(selectors, uploadUrl) {
        function uploadSummernoteImage(file, editor) {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('_token', '{{ csrf_token() }}');

            $.ajax({
                url: uploadUrl,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    $(editor).summernote('insertImage', response.url);
                },
                error: function(xhr) {
                    const message = xhr.responseJSON?.message || 'Image upload failed.';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Upload failed', message, 'error');
                        return;
                    }

                    alert(message);
                }
            });
        }

        selectors.forEach(function(selector) {
            const element = $(selector);

            if (!element.length || element.next('.note-editor').length) {
                return;
            }

            element.summernote({
                height: 320,
                callbacks: {
                    onImageUpload: function(files) {
                        for (const file of files) {
                            uploadSummernoteImage(file, this);
                        }
                    }
                }
            });
        });
    };
</script>
@endonce