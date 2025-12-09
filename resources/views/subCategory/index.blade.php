@include('layout.header')

<div class="container">
    <h1 style="margin-top: 10px; font-size: 24px;">Add Sub Category</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Sub Category</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <div id="alertContainer"></div>
            <form id="subcategoryForm" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="name" class="form-label">Subcategory Name</label>
                    <input type="text" class="form-control" id="name" name="name" required>
                    <div class="text-danger" id="nameError"></div>
                </div>

                <div class="mb-3">
                    <label for="category_type" class="form-label">Category Type</label>
                    <select class="form-control" id="category_type" name="category_type" required onchange="updateCategoryDropdown()">
                        <option value="">Select Category Type</option>
                        @foreach ($categories->unique('type') as $category)
                            <option value="{{ $category->type }}">
                                {{ $category->type == 1 ? 'Mens Wear' : ($category->type == 2 ? 'Women Wear' : ($category->type == 3 ? 'Kids Wear' : 'Unisex Wear')) }}
                            </option>
                        @endforeach
                    </select>
                    <div class="text-danger" id="category_typeError"></div>
                </div>

                <div class="mb-3">
                    <label for="category_id" class="form-label">Category</label>
                    <select class="form-control" id="category_id" name="category_id" required>
                        <option value="">Select Category</option>
                    </select>
                    <div class="text-danger" id="category_idError"></div>
                </div>

                <div class="mb-3" id="measurements-section" style="display: none;">
                    <label class="form-label">Select Measurements</label>
                    <div id="measurements-checkboxes"></div>
                </div>

                <div class="mb-3">
                    <label for="img_path" class="form-label">Image</label>
                    <input type="file" class="form-control" id="img_path" name="img_path" accept="image/*" onchange="previewImage(event)">
                    <div id="imgError" class="text-danger mt-2"></div>
                    <div id="imagePreviewContainer" class="mt-3" style="display:none;">
                        <img id="imagePreview" src="" alt="Image Preview" class="img-thumbnail" style="max-width: 150px;">
                        <button type="button" class="btn btn-danger mt-2" onclick="removeImage()">Remove</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" id="submitBtn">Submit</button>
            </form>
        </div>
    </div>

    <div class="card" style="margin-top:20px;">
        <div class="card-body">
            <h3 class="mt-4">Subcategories List</h3>
            <button class="btn btn-success mb-4" id="downloadExcelBtn">Download Excel</button>

            <table id="usersTable" class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category Type</th>
                        <th>Category</th>
                        <th>Subcategory Name</th>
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
    // Categories from PHP
    const categories = @json($categories);

    function updateCategoryDropdown() {
        const categoryType = document.getElementById('category_type').value;
        const categoryIdDropdown = document.getElementById('category_id');

        categoryIdDropdown.innerHTML = '<option value="">Select Category</option>';

        if (categoryType) {
            const filteredCategories = categories.filter(category => category.type == categoryType);
            filteredCategories.forEach(category => {
                const option = document.createElement('option');
                option.value = category.id;
                option.textContent = category.name;
                categoryIdDropdown.appendChild(option);
            });
        }
    }

    $(document).ready(function() {
        let table = $('#usersTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('subcategories.data') }}",
            columns: [
                { data: 'id' },
                { data: 'category_type' },
                { data: 'category' },
                { data: 'name' },
                { data: 'img_path', render: function(data) {
                    return data ? `<img src="${data}" alt="Subcategory Image" width="100">` : 'No Image';
                }},
                { data: 'actions' }
            ]
        });

        $('#subcategoryForm').on('submit', function(e) {
            e.preventDefault();
            const submitBtn = $('#submitBtn');
            submitBtn.prop('disabled', true).text('Submitting...');
            $('#alertContainer').empty();
            $('#nameError, #category_typeError, #category_idError, #imgError').empty();

            let formData = new FormData(this);

            $.ajax({
                url: "{{ route('subcategories.store') }}",
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    $('#alertContainer').html('<div class="alert alert-success">' + response.message + '</div>');
                    $('#subcategoryForm')[0].reset();
                    $('#imagePreviewContainer').hide();
                    table.ajax.reload();
                    submitBtn.prop('disabled', false).text('Submit');
                },
                error: function(xhr) {
                    let errors = xhr.responseJSON.errors;
                    if (errors) {
                        if (errors.name) $('#nameError').text(errors.name[0]);
                        if (errors.category_type) $('#category_typeError').text(errors.category_type[0]);
                        if (errors.category_id) $('#category_idError').text(errors.category_id[0]);
                        if (errors.img_path) $('#imgError').text(errors.img_path[0]);
                    }
                    submitBtn.prop('disabled', false).text('Submit');
                }
            });
        });

        $(document).on('click', '.delete-btn', function() {
            let id = $(this).data('id');
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('subcategories') }}/" + id,
                        type: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function(response) {
                            Swal.fire('Deleted!', response.message, 'success');
                            table.ajax.reload();
                        },
                        error: function() {
                            Swal.fire('Error!', 'Failed to delete the subcategory.', 'error');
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
yy