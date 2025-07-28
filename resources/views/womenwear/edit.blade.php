@include('layout.header')

<div class="container">

    <h1 style="margin-top: 10px; font-size: 24px;">Edit Women Wear's Top Sellers</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Women Wear's Top Sellers</a></li>
        </ul>
    </nav>

    <!-- Display validation errors -->

    <!-- Display error message if any -->
    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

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
            <!-- Banner Creation Form -->
            <form action="{{ route('womenwear.update', $womenwearedit->id) }}" method="POST"
                enctype="multipart/form-data" id="designerForm">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label class="form-label" for="type">Select Designer or Shop</label>
                    <select class="form-control" name="type" id="shop_name" onchange="updateNameDropdown()">
                        <option value="">Select</option>
                        <option value="Designer" {{ $womenwearedit->type == 'Designer' ? 'selected' : '' }}>Designer
                        </option>
                        <option value="Shop" {{ $womenwearedit->type == 'Shop' ? 'selected' : '' }}>Shop</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="name">Name</label>
                    <select class="form-control" name="name" id="name" onchange="updateProductDropdown()">
                        <option value="">Select</option>
                        @foreach ($vendordetails as $vendor)
                            <option value="{{ $vendor->vendor_type == 2 ? $vendor->username : $vendor->shop_name }}"
                                {{ $womenwearedit->name == $vendor->id ? 'selected' : '' }}
                                data-type="{{ $vendor->vendor_type }}" data-type2="{{ $vendor->id }}">
                                {{ $vendor->vendor_type == 2 ? $vendor->username : $vendor->shop_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="product">Product</label>
                    <select class="form-control" name="product_id" id="product">
                        <option value="">Select</option>
                        @foreach ($productdetails as $product)
                            <option value="{{ $product->id }}"
                                {{ $womenwearedit->product_id == $product->id ? 'selected' : '' }}>
                                {{ $product->product_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="brand_logo" class="form-label">Brand Logo Image <small>(1118x629)</small></label>
                    @if ($womenwearedit->brand_logo)
                        <div>
                            <img src="{{ asset('womenweartopsellerimages/' . $womenwearedit->brand_logo) }}"
                                alt="Brand Logo Image" width="100">
                        </div>
                    @endif
                    <input type="file" class="form-control" id="brand_logo" name="brand_logo" accept="image/*"
                        onchange="previewImage(event)">
                </div>

                <div id="imgError" class="text-danger mt-2"></div> <!-- Error container -->
                <div id="imagePreviewContainer" style="display: none;">
                    <img id="imagePreview" src="" alt="Image Preview"
                        style="max-width: 150px; margin-top: 10px;">
                    <button type="button" onclick="removeImage()" class="btn btn-danger mt-2">Remove Image</button>
                </div>


                <button type="submit" class="btn btn-primary" id="submitBtn">Update Women Wear's Top Sellers</button>
            </form>
        </div>
    </div>



</div>


@include('layout.footer')

<!-- Include DataTables CSS and JS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<!-- Include SweetAlert Library -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert/dist/sweetalert.min.js"></script>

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
        document.getElementById('brand_logo').value = ''; // Clear the input
        document.getElementById('imagePreview').src = ''; // Clear the preview
        document.getElementById('imagePreviewContainer').style.display = 'none'; // Hide the preview container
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

        // Function to update the search field options
        function updateSearchField() {
            // Clear existing options
            searchField_id.innerHTML = '';

            if (navigateType.value === '1') {
                // Populate with product details
                productDetails.forEach(product => {
                    const option = document.createElement('option');
                    option.value = product.id;
                    option.textContent = product.product_name;
                    searchField_id.appendChild(option);
                });
            } else if (navigateType.value === '2') {
                // Populate with vendor details
                vendorDetails.forEach(vendor => {
                    const option = document.createElement('option');
                    option.value = vendor.id;
                    option.textContent = vendor.shop_name;
                    searchField_id.appendChild(option);
                });
            }

            // Trigger change to update the hidden input for the initial selection
            searchField_id.dispatchEvent(new Event('change'));
        }

        // Update hidden input when the selection changes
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

<script>
    // Get the product details passed from the backend
    const productDetails = @json($productdetails); // All product details

    function updateDropdowns() {
        const shopTypeDropdown = document.getElementById('shop_name');
        const nameDropdown = document.getElementById('name');
        const productDropdown = document.getElementById('product');

        // Clear the product dropdown
        productDropdown.innerHTML = '<option value="">Select</option>';

        // Get the selected shop type (Designer or Shop)
        const selectedType = shopTypeDropdown.value;

        // Filter the name dropdown based on the selected shop type
        const options = nameDropdown.getElementsByTagName('option');
        for (let option of options) {
            if (
                (selectedType === "Designer" && option.dataset.type == 2) ||
                (selectedType === "Shop" && option.dataset.type == 1)
            ) {
                option.style.display = 'block'; // Show relevant options
            } else {
                option.style.display = 'none'; // Hide irrelevant options
            }
        }

        // Preserve the preselected name value
        const preselectedName = '{{ $womenwearedit->name ?? '' }}';
        if (preselectedName) {
            nameDropdown.value = preselectedName;
            updateProductDropdown(); // Update products based on the preselected name
        }
    }

    function updateProductDropdown() {
        const nameDropdown = document.getElementById('name');
        const productDropdown = document.getElementById('product');

        // Clear the product dropdown
        productDropdown.innerHTML = '<option value="">Select</option>';

        // Get the selected vendor ID from the 'data-type2' attribute
        const selectedOption = nameDropdown.selectedOptions[0];
        const selectedVendorId = selectedOption ? selectedOption.getAttribute('data-type2') : null;

        if (selectedVendorId) {
            // Filter products based on vendor_id
            const filteredProducts = productDetails.filter(product => product.vendor_id == selectedVendorId);

            if (filteredProducts.length > 0) {
                filteredProducts.forEach(product => {
                    const productOption = document.createElement('option');
                    productOption.value = product.id; // Product ID
                    productOption.textContent = product.product_name; // Product name
                    productDropdown.appendChild(productOption);
                });

                // Preserve the preselected product value
                const preselectedProduct = '{{ $womenwearedit->product_id ?? '' }}';
                if (preselectedProduct) {
                    productDropdown.value = preselectedProduct;
                }
            } else {
                const noProductOption = document.createElement('option');
                noProductOption.value = '';
                noProductOption.textContent = 'No products available';
                productDropdown.appendChild(noProductOption);
            }
        }
    }

    // Attach event listeners
    document.getElementById('shop_name').addEventListener('change', updateDropdowns);
    document.getElementById('name').addEventListener('change', updateProductDropdown);

    // Initialize dropdowns on page load
    document.addEventListener('DOMContentLoaded', () => {
        // Set the initial dropdowns based on the preselected database values
        const shopTypeDropdown = document.getElementById('shop_name');
        const nameDropdown = document.getElementById('name');

        // Set shop type and trigger the corresponding logic
        shopTypeDropdown.value = '{{ $womenwearedit->type ?? '' }}';
        updateDropdowns();

        // Ensure the name dropdown and product dropdown are populated with the correct values
        const preselectedName = '{{ $womenwearedit->name ?? '' }}';
        if (preselectedName) {
            nameDropdown.value = preselectedName;
            updateProductDropdown();
        }
    });
</script>
