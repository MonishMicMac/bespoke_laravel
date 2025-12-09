@include('layout.header')

<div class="container my-4">
    <h1 style="margin-top: 10px; font-size: 24px;">Edit Measurement</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="{{ route('measurements.index') }}">Measurement</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;">Edit</li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <div id="alertContainer"></div>
            <form id="editMeasurementForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <div class="mb-3">
                    <label for="type" class="form-label">Type</label>
                    <select class="form-control" name="type" id="type" required>
                        <option value="">Select</option>
                        <option value="1" {{ $measurement->type == 1 ? 'selected' : '' }}>Men</option>
                        <option value="2" {{ $measurement->type == 2 ? 'selected' : '' }}>Women</option>
                        <option value="3" {{ $measurement->type == 3 ? 'selected' : '' }}>Kids</option>
                    </select>
                    <div class="text-danger" id="typeError"></div>
                </div>

                <div class="mb-3">
                    <label for="name" class="form-label">Measurement Name</label>
                    <input type="text" id="name" name="name" class="form-control" value="{{ $measurement->name }}" required>
                    <div class="text-danger" id="nameError"></div>
                </div>

                <div class="mb-3">
                    <label for="img_path" class="form-label">Measurement Image</label>
                    <input type="file" id="img_path" name="img_path" class="form-control" onchange="previewImage(event)">
                    <div id="imgError" class="text-danger mt-2"></div>
                </div>

                <div id="imagePreviewContainer" class="mt-3" style="{{ $measurement->img_path ? 'display:block;' : 'display:none;' }}">
                    <img id="imagePreview" src="{{ $measurement->img_path ? asset('storage/' . $measurement->img_path) : '' }}" alt="Image Preview" style="width: 200px; cursor: pointer;">
                    <button type="button" class="btn btn-danger mt-2" onclick="removeImage()">Remove</button>
                </div>

                <button type="submit" class="btn btn-primary" id="submitBtn">Update Measurement</button>
            </form>
        </div>
    </div>
</div>

@include('layout.footer')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).ready(function() {
        $('#editMeasurementForm').on('submit', function(e) {
            e.preventDefault();
            const submitBtn = $('#submitBtn');
            submitBtn.prop('disabled', true).text('Submitting...');
            $('#alertContainer').empty();
            $('#typeError, #nameError, #imgError').empty();

            let formData = new FormData(this);

            $.ajax({
                url: "{{ route('measurements.update', $measurement) }}",
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    Swal.fire({
                        title: 'Success!',
                        text: response.message,
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        window.location.href = "{{ route('measurements.index') }}";
                    });
                },
                error: function(xhr) {
                    let errors = xhr.responseJSON.errors;
                    if (errors) {
                        if (errors.type) $('#typeError').text(errors.type[0]);
                        if (errors.name) $('#nameError').text(errors.name[0]);
                        if (errors.img_path) $('#imgError').text(errors.img_path[0]);
                    }
                    submitBtn.prop('disabled', false).text('Update Measurement');
                }
            });
        });
    });

    function previewImage(event) {
        const file = event.target.files[0];
        const errorContainer = document.getElementById('imgError');
        const previewContainer = document.getElementById('imagePreviewContainer');
        const previewImage = document.getElementById('imagePreview');

        errorContainer.innerText = '';
        previewContainer.style.display = 'none';

        if (file) {
            const validTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            const maxSize = 2 * 1024 * 1024;

            if (!validTypes.includes(file.type)) {
                errorContainer.innerText = 'Invalid file type. Please upload a JPEG or PNG image.';
                event.target.value = '';
                return;
            }

            if (file.size > maxSize) {
                errorContainer.innerText = 'File size exceeds 2MB. Please upload a smaller image.';
                event.target.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                previewImage.src = e.target.result;
                previewContainer.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    }

    function removeImage() {
        const fileInput = document.getElementById('img_path');
        const previewContainer = document.getElementById('imagePreviewContainer');
        const previewImage = document.getElementById('imagePreview');

        fileInput.value = '';
        previewImage.src = "{{ $measurement->img_path ? asset('storage/' . $measurement->img_path) : '' }}";
        previewContainer.style.display = "{{ $measurement->img_path ? 'block' : 'none' }}";
    }
</script>