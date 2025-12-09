@include('layout.header')

<div class="container my-4">
    <h1 style="margin-top: 10px; font-size: 24px;">Add Measurement</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Measurement</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <div id="alertContainer"></div>
            <form id="measurementForm" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="type" class="form-label">Type</label>
                    <select class="form-control" name="type" id="type" required>
                        <option value="">Select</option>
                        <option value="1">Men</option>
                        <option value="2">Women</option>
                        <option value="3">Kids</option>
                    </select>
                    <div class="text-danger" id="typeError"></div>
                </div>

                <div class="mb-3">
                    <label for="name" class="form-label">Measurement Name</label>
                    <input type="text" id="name" name="name" class="form-control" required>
                    <div class="text-danger" id="nameError"></div>
                </div>

                <div class="mb-3">
                    <label for="img_path" class="form-label">Measurement Image</label>
                    <input type="file" id="img_path" name="img_path" class="form-control" onchange="previewImage(event)">
                    <div id="imgError" class="text-danger mt-2"></div>
                </div>

                <div id="imagePreviewContainer" class="mt-3" style="display:none;">
                    <img id="imagePreview" src="" alt="Image Preview" style="width: 200px; cursor: pointer;">
                    <button type="button" class="btn btn-danger mt-2" onclick="removeImage()">Remove</button>
                </div>

                <button type="submit" class="btn btn-primary" id="submitBtn">Add Measurement</button>
            </form>
        </div>
    </div>

    <br><br>

    <div class="card">
        <div class="card-body">
            <h2 class="mb-4">Measurement List</h2>
            <button id="downloadExcel" class="btn btn-success mb-4">Download Excel</button>

            <table class="table table-striped table-bordered" id="measurementsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Name</th>
                        <th>Image</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

@include('layout.footer')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).ready(function() {
        // Initialize DataTable with server-side processing
        let table = $('#measurementsTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('measurements.data') }}",
            columns: [
                { data: 'id', searchable: false, orderable: false },
                { data: 'type', render: function(data) {
                    switch(parseInt(data)) {
                        case 1: return 'Men';
                        case 2: return 'Women';
                        case 3: return 'Kids';
                        default: return 'Unknown Type';
                    }
                }},
                { data: 'name' },
                { data: 'img_path', searchable: false, orderable: false, render: function(data) {
                    return data ? `<img src="${data}" alt="Measurement Image" width="100">` : 'No Image';
                }},
                { data: 'actions', searchable: false, orderable: false }
            ]
        });

        // Handle form submission via AJAX
        $('#measurementForm').on('submit', function(e) {
            e.preventDefault();
            const submitBtn = $('#submitBtn');
            submitBtn.prop('disabled', true).text('Submitting...');
            $('#alertContainer').empty();
            $('#typeError, #nameError, #imgError').empty();

            let formData = new FormData(this);

            $.ajax({
                url: "{{ route('measurements.store') }}",
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    $('#alertContainer').html('<div class="alert alert-success">' + response.message + '</div>');
                    $('#measurementForm')[0].reset();
                    $('#imagePreviewContainer').hide();
                    table.ajax.reload();
                    submitBtn.prop('disabled', false).text('Add Measurement');
                },
                error: function(xhr) {
                    let errors = xhr.responseJSON.errors;
                    if (errors) {
                        if (errors.type) $('#typeError').text(errors.type[0]);
                        if (errors.name) $('#nameError').text(errors.name[0]);
                        if (errors.img_path) $('#imgError').text(errors.img_path[0]);
                    }
                    submitBtn.prop('disabled', false).text('Add Measurement');
                }
            });
        });

        // Handle delete via AJAX
        $(document).on('click', '.delete-btn', function() {
            let id = $(this).data('id');
            Swal.fire({
                title: 'Are you sure?',
                text: "This will delete the measurement!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'No, cancel!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('measurements') }}/" + id,
                        type: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function(response) {
                            Swal.fire('Deleted!', response.message, 'success');
                            table.ajax.reload();
                        },
                        error: function() {
                            Swal.fire('Error!', 'Failed to delete the measurement.', 'error');
                        }
                    });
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
        previewImage.src = '';
        previewContainer.style.display = 'none';
    }
</script>