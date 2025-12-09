@include('layout.header')

<div class="container">
    <h1 style="margin-top: 10px; font-size: 24px;">Edit Sub Category</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="{{ route('subcategories.index') }}">Sub Category</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <div id="alertContainer"></div>
            <form id="editSubcategoryForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <div class="mb-3">
                    <label for="name" class="form-label">Subcategory Name</label>
                    <input type="text" class="form-control" id="name" name="name" value="{{ $subcategory->name }}" required>
                    <div class="text-danger" id="nameError"></div>
                </div>

                <div class="mb-3">
                    <label for="category_type" class="form-label">Category Type</label>
                    <select class="form-control" id="category_type" name="category_type" required onchange="updateCategoryDropdown()">
                        <option value="">Select Category Type</option>
                        @foreach ($categorytypeunique as $category)
                            <option value="{{ $category->type }}" {{ $category->type == $subcategory->category_type ? 'selected' : '' }}>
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
                    @if ($subcategory->img_path)
                        <div>
                            <img src="{{ asset('storage/' . $subcategory->img_path) }}" alt="Subcategory Image" width="100">
                        </div>
                    @endif
                    <input type="file" class="form-control" id="img_path" name="img_path" accept="image/*" onchange="previewImage(event)">
                    <div id="imgError" class="text-danger mt-2"></div>
                    <div id="imagePreviewContainer" class="mt-3" style="display:none;">
                        <img id="imagePreview" src="" alt="Image Preview" class="img-thumbnail" style="max-width: 150px;">
                        <button type="button" class="btn btn-danger mt-2" onclick="removeImage()">Remove</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" id="submitBtn">Update</button>
            </form>
        </div>
    </div>
</div>

@include('layout.footer')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const categories = @json($categories);
    const measurements = @json($measurements);
    const selectedMeasurements = @json($subcategory->measurements->pluck('id'));

    document.addEventListener('DOMContentLoaded', function () {
        updateCategoryDropdown();
    });

    function updateCategoryDropdown() {
        const categoryType = document.getElementById('category_type').value;
        const categoryIdDropdown = document.getElementById('category_id');
        const measurementsSection = document.getElementById('measurements-section');
        const measurementsCheckboxes = document.getElementById('measurements-checkboxes');

        categoryIdDropdown.innerHTML = '<option value="">Select Category</option>';
        measurementsCheckboxes.innerHTML = '';
        measurementsSection.style.display = 'none';

        if (categoryType) {
            const filteredCategories = categories.filter(category => category.type == categoryType);
            filteredCategories.forEach(category => {
                const option = document.createElement('option');
                option.value = category.id;
                option.textContent = category.name;
                option.selected = category.id == {{ $subcategory->category_id }};
                categoryIdDropdown.appendChild(option);
            });

            if (['1', '2', '3'].includes(categoryType)) {
                measurementsSection.style.display = 'block';
                const filteredMeasurements = measurements.filter(m => m.type == categoryType);
                filteredMeasurements.forEach(m => {
                    const div = document.createElement('div');
                    const checked = selectedMeasurements.includes(m.id) ? 'checked' : '';
                    div.innerHTML = `<input type="checkbox" name="measurement_ids[]" value="${m.id}" ${checked}> ${m.name}`;
                    measurementsCheckboxes.appendChild(div);
                });
            }
        }
    }

    $(document).ready(function() {
        $('#editSubcategoryForm').on('submit', function(e) {
            e.preventDefault();
            const submitBtn = $('#submitBtn');
            submitBtn.prop('disabled', true).text('Submitting...');
            $('#alertContainer').empty();
            $('#nameError, #category_typeError, #category_idError, #imgError').empty();

            let formData = new FormData(this);

            $.ajax({
                url: "{{ route('subcategories.update', $subcategory) }}",
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    Swal.fire({
                        title: 'Success!',
                        text: response.message,
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        window.location.href = "{{ route('subcategories.index') }}";
                    });
                },
                error: function(xhr) {
                    let errors = xhr.responseJSON.errors;
                    if (errors) {
                        if (errors.name) $('#nameError').text(errors.name[0]);
                        if (errors.category_type) $('#category_typeError').text(errors.category_type[0]);
                        if (errors.category_id) $('#category_idError').text(errors.category_id[0]);
                        if (errors.img_path) $('#imgError').text(errors.img_path[0]);
                    }
                    submitBtn.prop('disabled', false).text('Update');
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