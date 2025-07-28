@include('layout.header')
<div class="container">

    <h1 style="margin-top: 10px; font-size: 24px;">Edit Shop in Spotlight</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Shop in Spotlight</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('spotlight.update', $spotlightedit->id) }}" method="POST"
                enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label class="form-label" for="shop_name">Shop Name</label>

                    <!-- Dropdown for selecting shop name -->
                    <select name="shop_name" id="shop_name" class="form-control">
                        <option value="">--Select--</option>
                        @foreach ($vendordetails as $vendor)
                        <option value="{{ $vendor->shop_name }}"
                            data-shop-id="{{ $vendor->id }}"
                            @if ($vendor->shop_name == $spotlightedit->shop_name) selected @endif>
                            {{ $vendor->shop_name }}
                        </option>
                        @endforeach
                    </select>
                </div>



                <input type="hidden" name="shop_id" id="shop_id" class="form-control" readonly
                    value="{{ $spotlightedit->shop_id }}">


                <div class="mb-3">
                    <label for="img_path" class="form-label">Background Image <small>(1600x1600)</small></label>
                    @if ($spotlightedit->background_image)
                    <div>
                        <img src="{{ asset('spotlightimages/' . $spotlightedit->background_image) }}"
                            alt="Background Image" width="100">
                    </div>
                    @endif
                    <input type="file" class="form-control" id="img_path" name="img_path" accept="image/*"
                        onchange="previewImage(event)">
                </div>

                <div id="imgError" class="text-danger mt-2"></div> <!-- Error container -->
                <div id="imagePreviewContainer" style="display: none;">
                    <img id="imagePreview" src="" alt="Image Preview"
                        style="max-width: 150px; margin-top: 10px;">
                    <button type="button" onclick="removeImage()" class="btn btn-danger mt-2">Remove Image</button>
                </div>


                <div class="form-group">
                    <label for="price">Price</label>
                    <input type="text" class="form-control" name="price" id="price"
                        value="{{ $spotlightedit->price }}">
                </div>

                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" class="form-control" name="title" id="title"
                        value="{{ $spotlightedit->title }}">
                </div>


                <div class="mb-3">
                    <label for="brand_logo" class="form-label">Brand Logo Image <small>(1118x629)</small></label>
                    @if ($spotlightedit->brand_logo)
                    <div>
                        <img src="{{ asset('spotlightimages/' . $spotlightedit->brand_logo) }}"
                            alt="Brand Logo Image" width="100">
                    </div>
                    @endif
                    <input type="file" class="form-control" id="brand_logo" name="brand_logo" accept="image/*"
                        onchange="previewImage2(event)">

                    <div id="imgError2" class="text-danger mt-2"></div> <!-- Error container -->
                    <div id="imagePreviewContainer2" style="display: none;">
                        <img id="imagePreview2" src="" alt="Image Preview"
                            style="max-width: 150px; margin-top: 10px;">
                        <button type="button" onclick="removeImage2()" class="btn btn-danger mt-2">Remove
                            Image</button>
                    </div>
                </div>



                <button type="submit" class="btn btn-primary">Update</button>
            </form>
        </div>
    </div>

</div>
@include('layout.footer')
<script>
  document.getElementById('shop_name').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const vendorId = selectedOption.getAttribute('data-shop-id'); // Get the vendor ID

    document.getElementById('shop_id').value = vendorId || ''; // Update the hidden input
});
</script>
<script>
    // Preview image before uploading
    function previewImage(event) {
        const file = event.target.files[0];
        const errorContainer = document.getElementById('imgError');

        // Clear any previous error messages
        errorContainer.innerText = '';

        if (file) {
            // Check file type
            const validTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            if (!validTypes.includes(file.type)) {
                errorContainer.innerText = 'Invalid file type. Please upload a JPEG or PNG image.';
                document.getElementById('img_path').value = ''; // Clear the input
                return;
            }

            // Check file size (e.g., 2MB = 2 * 1024 * 1024 bytes)
            const maxSize = 2 * 1024 * 1024;
            if (file.size > maxSize) {
                errorContainer.innerText = 'File size exceeds 2MB. Please upload a smaller image.';
                document.getElementById('img_path').value = ''; // Clear the input
                return;
            }

            // Check image dimensions
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.src = e.target.result;

                img.onload = function() {
                    const width = img.width;
                    const height = img.height;

                    if (width !== 1600 || height !== 1600) {
                        errorContainer.innerText =
                            'Invalid dimensions. Please upload an image with dimensions 1600x1600.';
                        document.getElementById('img_path').value = ''; // Clear the input
                        return;
                    }

                    // If all checks pass, display the preview
                    const imagePreview = document.getElementById('imagePreview');
                    imagePreview.src = e.target.result;
                    document.getElementById('imagePreviewContainer').style.display = 'block';
                };
            };

            reader.readAsDataURL(file);
        }
    }

    // Remove image preview and reset file input
    function removeImage() {
        document.getElementById('img_path').value = ''; // Corrected here
        document.getElementById('imagePreview').src = '';
        document.getElementById('imagePreviewContainer').style.display = 'none';
    }
</script>
<script>
    // Preview image before uploading for brand logo
    function previewImage2(event) {
        const file = event.target.files[0];
        const errorContainer = document.getElementById('imgError2');

        // Clear any previous error messages
        errorContainer.innerText = '';

        if (file) {
            // Check file type
            const validTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            if (!validTypes.includes(file.type)) {
                errorContainer.innerText = 'Invalid file type. Please upload a JPEG or PNG image.';
                document.getElementById('brand_logo').value = ''; // Clear the input
                return;
            }

            // Check file size (e.g., 2MB = 2 * 1024 * 1024 bytes)
            const maxSize = 2 * 1024 * 1024;
            if (file.size > maxSize) {
                errorContainer.innerText = 'File size exceeds 2MB. Please upload a smaller image.';
                document.getElementById('brand_logo').value = ''; // Clear the input
                return;
            }

            // Check image dimensions
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.src = e.target.result;

                img.onload = function() {
                    const width = img.width;
                    const height = img.height;

                    if (width !== 1118 || height !== 629) {
                        errorContainer.innerText =
                            'Invalid dimensions. Please upload an image with dimensions 1118x629.';
                        document.getElementById('brand_logo').value = ''; // Clear the input
                        return;
                    }

                    // If all checks pass, display the preview
                    const imagePreview = document.getElementById('imagePreview2');
                    imagePreview.src = e.target.result;
                    document.getElementById('imagePreviewContainer2').style.display = 'block';
                };
            };

            reader.readAsDataURL(file);
        }
    }

    // Remove image preview and reset file input for brand logo
    function removeImage2() {
        document.getElementById('brand_logo').value = '';
        document.getElementById('imagePreview2').src = '';
        document.getElementById('imagePreviewContainer2').style.display = 'none';
    }
</script>