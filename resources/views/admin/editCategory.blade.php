@include('layout.header')

<div class="container my-4">

    <h1 style="margin-top: 10px; font-size: 24px;">Edit Category</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Category</a></li>
        </ul>
    </nav>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('categories.update', $category->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="category_type" class="form-label">Category Type</label>
                    <select class="form-control" name="category_type" id="category_type" required>
                        <option value="">Select</option>
                        <option value="1" {{ $category->type == 1 ? 'selected' : '' }}>Mens Wear</option>
                        <option value="2" {{ $category->type == 2 ? 'selected' : '' }}>Women Wear</option>
                        <option value="3" {{ $category->type == 3 ? 'selected' : '' }}>Kids Wear</option>
                        <option value="4" {{ $category->type == 4 ? 'selected' : '' }}>Unisex Wear</option>
                    </select>
                    @error('category_type')
                    <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>


                <div class="mb-3">
                    <label for="category_name" class="form-label">Category Name</label>
                    <input type="text" id="category_name" name="name" class="form-control" value="{{ old('name', $category->name) }}" required>
                    @error('name')
                    <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="category_image" class="form-label">Category Image <small>(720x851)</small></label>

                    @if ($category->img_path)
                    <div id="currentImageContainer" class="mb-2">
                        <img src="{{ url('storage/' . $category->img_path) }}" alt="Current Category Image" class="img-thumbnail"
                            style="max-width: 150px;">
                    </div>
                    @endif

                    <input type="file" id="category_image" name="img_path" class="form-control">
                    <div id="imgError" class="text-danger mt-2"></div> <!-- Error container -->

                    <!-- Image Preview -->
                    <div id="imagePreviewContainer" class="mt-3" style="display:none;">
                        <img id="imagePreview" src="" alt="Image Preview" class="img-thumbnail" style="max-width: 150px;">
                        <button type="button" class="btn btn-danger btn-sm mt-2" onclick="removeImage()">Remove</button>
                    </div>
                </div>



                <button type="submit" class="btn btn-primary">Update Category</button>
            </form>

        </div>
    </div>
</div>

@include('layout.footer')

<script>
    document.getElementById("category_image").addEventListener("change", function(event) {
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
                    if (img.width !== 720 || img.height !== 851) {
                        errorContainer.innerText = "Invalid dimensions. Please upload an image with dimensions 720x851.";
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
        const fileInput = document.getElementById("category_image");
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