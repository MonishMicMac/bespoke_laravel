@include('layout.header')
<div class="container">
    <h1 style="margin-top: 10px; font-size: 24px;">Edit Sub Category</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Sub Category</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('subcategories.update', $subcategory->id) }}" method="POST"
                enctype="multipart/form-data">
                @csrf
                @method('PUT')
                {{-- @dd($subcategory); --}}
                <div class="mb-3">
                    <label for="name" class="form-label">Subcategory Name</label>
                    <input type="text" class="form-control" id="name" name="name"
                        value="{{ old('name', $subcategory->name) }}" required>

                    {{-- Display validation error for name field --}}
                    @if ($errors->has('name'))
                        <div class="text-danger">{{ $errors->first('name') }}</div>
                    @endif
                </div>

                <div class="mb-3">
                    <label for="category_type" class="form-label">Category Type</label>
                    <select class="form-control" id="category_type" name="category_type" required onchange="updateCategoryDropdown()">
                        <option value="">Select Category</option>
                        @foreach ($categorytypeunique as $category)
                            <option value="{{ $category->type }}" 
                                {{ $category->type == old('category_type', $subcategory->category_type) ? 'selected' : '' }}>
                                {{ $category->type == 1 ? 'Mens Wear' : ($category->type == 2 ? 'Women Wear' : ($category->type == 3 ? 'Kids Wear' : 'Unisex Wear')) }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_type')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="category_id" class="form-label">Category</label>
                    <select class="form-control" id="category_id" name="category_id" required>
                        <option value="">Select Category</option>
                    </select>
                </div>

              

                <div class="mb-3">
                    <label for="img_path" class="form-label">Sub Category Image <small>(1000x1000)</small></label>
                    @if ($subcategory->img_path)
                        <div>
                            <img src="{{ asset('storage/' . $subcategory->img_path) }}" alt="Subcategory Image"
                                width="100">
                        </div>
                    @endif
                    <input type="file" class="form-control" id="img_path" name="img_path" accept="image/*">


                    <div id="imgError" class="text-danger mt-2"></div> <!-- Error container -->

                    <!-- Image Preview -->
                    <div id="imagePreviewContainer" class="mt-3" style="display:none;">
                        <img id="imagePreview" src="" alt="Image Preview" class="img-thumbnail"
                            style="max-width: 150px;">
                        <button type="button" class="btn btn-danger btn-sm mt-2"
                            onclick="removeImage()">Remove</button>
                    </div>


                </div>

                <button type="submit" class="btn btn-primary">Update</button>
            </form>
        </div>
    </div>

</div>
@include('layout.footer')
<script>
   const categories = @json($categories); // Pass categories from Laravel to JavaScript
    const oldCategoryId = @json(old('category_id', $subcategory->category_id)); // Get old/existing value
    const oldCategoryType = @json(old('category_type', $subcategory->category_type)); // Retain category type

    document.addEventListener('DOMContentLoaded', function () {
        const categoryTypeDropdown = document.getElementById('category_type');
        const categoryIdDropdown = document.getElementById('category_id');

        // Set category type if it exists in DB
        if (oldCategoryType) {
            categoryTypeDropdown.value = oldCategoryType;
        }

        updateCategoryDropdown();

        // Preserve selected category name
        if (oldCategoryId) {
            categoryIdDropdown.value = oldCategoryId;
        }
    });

    function updateCategoryDropdown() {
        const categoryType = document.getElementById('category_type').value;
        const categoryIdDropdown = document.getElementById('category_id');

        // Clear existing options
        categoryIdDropdown.innerHTML = '<option value="">Select Category</option>';

        // Filter categories based on selected category type
        const filteredCategories = categories.filter(category => category.type == categoryType);

        // Populate category dropdown
        filteredCategories.forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;

            // Set selected category if it matches old/existing category ID
            if (category.id == oldCategoryId) {
                option.selected = true;
            }

            categoryIdDropdown.appendChild(option);
        });
    }
</script>
<script>
    document.getElementById("img_path").addEventListener("change", function(event) {
        const file = event.target.files[0];
        const errorContainer = document.getElementById("imgError");
        const previewContainer = document.getElementById("imagePreviewContainer");
        const previewImage = document.getElementById("imagePreview");

        // Reset previous errors and preview
        errorContainer.innerText = "";
        previewContainer.style.display = "none";

        if (file) {
            const validTypes = ["image/jpeg", "image/png", "image/jpg"];
            const maxSize = 2 * 1024 * 1024; // 2MB

            // Validate file type
            if (!validTypes.includes(file.type)) {
                errorContainer.innerText = "Invalid file type. Please upload a JPEG or PNG image.";
                event.target.value = "";
                return;
            }

            // Validate file size
            if (file.size > maxSize) {
                errorContainer.innerText = "File size exceeds 2MB. Please upload a smaller image.";
                event.target.value = "";
                return;
            }

            // Validate dimensions
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.src = e.target.result;

                img.onload = function() {
                    if (img.width !== 1000 || img.height !== 1000) {
                        errorContainer.innerText =
                            "Invalid dimensions. Please upload an image with dimensions 1000x1000.";
                        event.target.value = "";
                        return;
                    }

                    // Display preview if valid
                    previewImage.src = e.target.result;
                    previewContainer.style.display = "block";
                };
            };
            reader.readAsDataURL(file);
        }
    });

    function removeImage() {
        const fileInput = document.getElementById("img_path");
        const previewContainer = document.getElementById("imagePreviewContainer");
        const previewImage = document.getElementById("imagePreview");
        const errorContainer = document.getElementById("imgError");

        // Clear input, preview, and errors
        fileInput.value = "";
        previewImage.src = "";
        previewContainer.style.display = "none";
        errorContainer.innerText = "";
    }
</script>
