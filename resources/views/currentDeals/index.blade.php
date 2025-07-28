@include('layout.header')

<div class="container">


    <h1 style="margin-top: 10px; font-size: 24px;">Add Top Current Deals</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Top Current Deals</a></li>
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
            <form action="{{route('currentdeals.store')}}" method="POST" enctype="multipart/form-data" id="designerForm">
                @csrf

                <div class="form-group">
                    <label class="form-label" for="type">Select Designer or Shop</label>
                    <select class="form-control" name="type" id="shop_name" onchange="updateNameDropdown()">
                        <option value="">Select</option>
                        <option value="Designer">Designer</option>
                        <option value="Shop">Shop</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="name">Name</label>
                    <select class="form-control" name="name" id="name" onchange="updateProductDropdown()">
                        <option value="">Select</option>
                        @foreach ($vendoroption as $vendor)
                        <option
                            value="{{ $vendor->vendor_type == 2 ? $vendor->username : $vendor->shop_name }}"
                            data-type="{{ $vendor->vendor_type }}"
                            data-type2="{{ $vendor->id }}"
                            class="vendor-option">
                            {{ $vendor->vendor_type == 2 ? $vendor->username : $vendor->shop_name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Product Dropdown -->
                <div class="form-group">
                    <label class="form-label" for="product">Product</label>
                    <select class="form-control" name="product_id" id="product">
                        <option value="">Select</option>
                    </select>
                </div>


                <!-- Image Preview Section -->
                <div id="imagePreviewContainer" class="mt-3" style="display:none;">
                    <img id="imagePreview" src="" alt="Image Preview" style="width: 200px; cursor: pointer;"
                        onclick="openModal()">
                    <!-- Remove button next to preview -->
                    <button type="button" id="removeBtn" class="btn btn-danger" onclick="removeImage()">Remove</button>
                </div>

                <button type="submit" class="btn btn-primary" id="submitBtn">Add Current Deals</button>
            </form>
        </div>
    </div>


    <div class="card" style="margin-top: 20px;">
        <div class="card-body">
            <!-- Data Table Section for Existing Banners -->
            <div class="mt-5">
                <h2>Existing Current Deals</h2>
                <table id="DesignerTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>S.no</th>
                            <th>Type</th>
                            <th>Name</th>
                            <th>Product</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 0; @endphp
                        <!-- Loop through the spotlights and display them in the table -->
                        @foreach($currentdeals as $currentdeals)
                        <tr>
                            <td>{{ ++$no }}</td>
                            <td>{{ ucfirst($currentdeals->type) }}</td>
                            <td>{{ ucfirst($currentdeals->name) }}</td>
                            <td>
                                {{ $productdetails->firstWhere('id', $currentdeals->product_id)->product_name ?? 'N/A' }}
                            </td>



                            <td>
                                <div style="display: flex; align-items: center; gap: 10px; justify-content: center;">
                                <a href="{{route('currentdeals.edit',$currentdeals->id)}}" class="btn btn-primary">  <img src="http://3.7.112.78/bespoke/public/editDelete/edit.png" alt="Edit" style="width: 20px; height: 20px; display: flex; align-items: center;filter: invert(1);"></a>

                                <form action="{{ route('currentdeals.delete', $currentdeals->id) }}" method="POST" class="delete-form"
                                    style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="delete-btn btn btn-primary" style=" display: flex; align-items: center;">  <img src="http://3.7.112.78/bespoke/public/editDelete/trash.png" alt="Delete" style="width: 20px; height: 20px;display: flex; align-items: center;filter: invert(1);">
                                    </button></button>
                                </form>
                            </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <!-- Modal for Image Preview -->
    <div class="modal" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalLabel">Image Preview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <img id="modalImage" src="" alt="Large Preview" class="img-fluid"
                        style="max-width: 100%; max-height: 400px;">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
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
                    document.getElementById('imgInput').value = ''; // Clear the input
                    return;
                }

                // Check file size (e.g., 2MB = 2 * 1024 * 1024 bytes)
                const maxSize = 2 * 1024 * 1024;
                if (file.size > maxSize) {
                    errorContainer.innerText = 'File size exceeds 2MB. Please upload a smaller image.';
                    document.getElementById('imgInput').value = ''; // Clear the input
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
                            document.getElementById('imgInput').value = ''; // Clear the input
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
            document.getElementById('imgInput').value = '';
            document.getElementById('imagePreview').src = '';
            document.getElementById('imagePreviewContainer').style.display = 'none';
        }

        // SweetAlert confirmation for delete action
        $(document).on('click', '.delete-btn', function(event) {
            const form = $(this).closest('.delete-form');

            // Show SweetAlert confirmation dialog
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
                    // Submit the form
                    form.submit();
                }
            });
        });
    </script>
    <script>
        // Get the product details passed from the backend
        const productDetails = @json($productdetails); // All product details

        function updateProductDropdown() {
            const nameDropdown = document.getElementById('name');
            const productDropdown = document.getElementById('product');

            // Clear current product options
            productDropdown.innerHTML = '<option value="">Select</option>';

            // Get the selected vendor ID from the 'data-type2' attribute
            const selectedOption = nameDropdown.selectedOptions[0]; // Get the selected <option> element
            const selectedVendorId = selectedOption ? selectedOption.getAttribute('data-type2') : null;

            // If a vendor is selected
            if (selectedVendorId) {
                // Filter products based on vendor_id
                const filteredProducts = productDetails.filter(product => product.vendor_id == selectedVendorId);

                if (filteredProducts.length > 0) {
                    // Populate the product dropdown with filtered products
                    filteredProducts.forEach(product => {
                        const productOption = document.createElement('option');
                        productOption.value = product.id; // Product ID
                        productOption.textContent = product.product_name; // Product name
                        productDropdown.appendChild(productOption);
                    });
                } else {
                    // If no products are found, show a placeholder
                    const noProductOption = document.createElement('option');
                    noProductOption.value = '';
                    noProductOption.textContent = 'No products available';
                    productDropdown.appendChild(noProductOption);
                }
            }
        }
    </script>

    <script>
        function updateNameDropdown() {
            const selectedType = document.getElementById('shop_name').value;
            const nameDropdown = document.getElementById('name');

            // Get all the options in the 'name' dropdown
            const options = nameDropdown.getElementsByTagName('option');

            // Loop through each option and show/hide based on the selected value
            for (let option of options) {
                if (selectedType === "Designer" && option.dataset.type == 2) {
                    // Show Designer options (vendor_type == 2)
                    option.style.display = 'block';
                } else if (selectedType === "Shop" && option.dataset.type == 1) {
                    // Show Shop options (vendor_type == 1)
                    option.style.display = 'block';
                } else {
                    // Hide other options that don't match the selected type
                    option.style.display = 'none';
                }
            }
        }
    </script>