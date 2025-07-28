@include('layout.header')

<div class="container">

    <h1 style="margin-top: 10px; font-size: 24px;">Edit App Banner</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">App Banner</a></li>
        </ul>
    </nav>

    <!-- Display validation errors -->
    @if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form action="{{ route('banners.update', $banner->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT') <!-- Use PUT method for updating -->

                <div class="form-group">
                    <label for="img_path">Banner Image</label>
                    <input type="file" name="img_path" id="imgInput" class="form-control" onchange="previewImage(event)">
                    @if ($banner->img_path)
                    <img src="{{ asset('storage/' . $banner->img_path) }}" alt="Banner Image" style="width: 200px; margin-top: 10px;">
                    @endif
                </div>
                <div id="imgError" class="text-danger mt-2"></div> <!-- Error container -->
                <div id="imagePreviewContainer" style="display: none;">
                    <img id="imagePreview" src="" alt="Image Preview" style="max-width: 150px; margin-top: 10px;">
                    <button type="button" onclick="removeImage()" class="btn btn-danger mt-2">Remove Image</button>
                </div>

                <div class="form-group">
                    <label for="type">Banner Type</label>
                    <select name="type" class="form-control" required>


                        <option value="homepage" {{ $banner->type == 'homepage' ? 'selected' : '' }}>homepage</option>
                        <option value="promo" {{ $banner->type == 'promo' ? 'selected' : '' }}>Promo</option>
                        <option value="advertisement" {{ $banner->type == 'advertisement' ? 'selected' : '' }}>Advertisement</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="type">Navigate</label>
                    <select id="navigateType" name="navigate" class="form-control" required>
                        <option value="">--Select--</option>
                        <option value="1" {{ $banner->navigate == '1' ? 'selected' : '' }}>Navigate to Product</option>
                        <option value="2" {{ $banner->navigate == '2' ? 'selected' : '' }}>Navigate to Shop or Designer</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="details">Search Field</label>
                    <select id="searchfield_id" name="searchfield_id" class="form-control" required>
                        <!-- Options will be dynamically updated based on selection -->
                    </select>
                </div>

                <input type="hidden" id="searchfield_text" name="searchfield_text" />

                <button type="submit" class="btn btn-primary">Update Banner</button>
            </form>
        </div>
    </div>

</div>

@include('layout.footer')
<script>
    // Initialize DataTable
    $(document).ready(function() {
        $('#DesignerTable').DataTable();
    });

    // Disable submit button after form submission to prevent multiple submissions
    document.getElementById('designerForm').onsubmit = function() {
        document.getElementById('submitBtn').disabled = true;
        document.getElementById('submitBtn').innerText = 'Submitting...';
    };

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
                document.querySelector('[name="img_path"]').value = ''; // Clear the input
                return;
            }

            // Check file size (e.g., 2MB = 2 * 1024 * 1024 bytes)
            const maxSize = 2 * 1024 * 1024;
            if (file.size > maxSize) {
                errorContainer.innerText = 'File size exceeds 2MB. Please upload a smaller image.';
                document.querySelector('[name="img_path"]').value = ''; // Clear the input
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

                    if (width !== 960 || height !== 576) {
                        errorContainer.innerText = 'Invalid dimensions. Please upload an image with dimensions 960x576.';
                        document.querySelector('[name="img_path"]').value = ''; // Clear the input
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

    // Open image in modal for a larger view
    function openModal() {
        const imagePreview = document.getElementById('imagePreview');
        const modalImage = document.getElementById('modalImage');
        modalImage.src = imagePreview.src;

        var myModal = new bootstrap.Modal(document.getElementById('imageModal'));
        myModal.show();
    }

    // Remove image preview and reset file input
    function removeImage() {
        document.querySelector('[name="img_path"]').value = '';
        document.getElementById('imagePreview').src = '';
        document.getElementById('imagePreviewContainer').style.display = 'none';
    }
    // SweetAlert confirmation for delete action
    $(document).on('click', '.delete-btn', function(event) {
        const form = $(this).closest('.delete-form');

        // Show SweetAlert confirmation dialog
        swal({
            title: "Are you sure?",
            text: "This banner will be deleted!",
            icon: "warning",
            buttons: true,
            dangerMode: true,
        }).then((willDelete) => {
            if (willDelete) {
                form.submit();
            }
        });
    });
</script>
<script>
 document.addEventListener('DOMContentLoaded', function() {
    const navigateType = document.getElementById('navigateType');
    const searchField_id = document.getElementById('searchfield_id');
    const searchFieldText = document.getElementById('searchfield_text');

    const productDetails = @json($productdetails);
    const vendorDetails = @json($vendordetails);
    const selectedSearchFieldId = "{{ $banner->searchfield_id }}"; // Get the selected value from the database

    // Function to update the search field options
    function updateSearchField() {
        searchField_id.innerHTML = ''; // Clear existing options

        let data = [];

        if (navigateType.value === '1') {
            data = productDetails;
        } else if (navigateType.value === '2') {
            data = vendorDetails;
        }

        data.forEach(item => {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.product_name || item.shop_name;

            // Set the selected attribute if it matches the database value
            if (item.id == selectedSearchFieldId) {
                option.selected = true;
            }

            searchField_id.appendChild(option);
        });

        // Update hidden field with the selected value
        if (searchField_id.options.length > 0) {
            searchFieldText.value = searchField_id.options[searchField_id.selectedIndex].textContent;
        }
    }

    // Update hidden input when selection changes
    searchField_id.addEventListener('change', function() {
        const selectedOption = searchField_id.options[searchField_id.selectedIndex];
        searchFieldText.value = selectedOption ? selectedOption.textContent : '';
    });

    // Add event listener for changes in the navigate type dropdown
    navigateType.addEventListener('change', updateSearchField);

    // Initialize with the default selection
    updateSearchField();
});

</script>