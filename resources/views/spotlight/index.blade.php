@include('layout.header')

<div class="container">

    <h1 style="margin-top: 10px; font-size: 24px;">Add Shop in Spotlight</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Shop in Spotlight</a></li>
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
            <form action="{{ route('spotlight.store') }}" method="POST" enctype="multipart/form-data"
                id="spotlightForm">
                @csrf


                <div class="form-group">
                    <label for="shop_name">Shop Name</label>
                    <select name="shop_name" id="shop_name" class="form-control" required>
                        <option value="">--Select--</option>
                        @foreach ($vendordetails as $vendor)
                            <option value="{{ $vendor->shop_name }}" data-id="{{ $vendor->id }}">
                                {{ $vendor->shop_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <input type="hidden" name="shop_id" id="shop_id" class="form-control" readonly value="">


                <div class="form-group">
                    <label for="img_path">Background Image <small>(1600x1600)</small></label>
                    <input type="file" name="img_path" class="form-control" id="imgInput" required
                        onchange="previewImage(event)">
                    <small id="imgError" class="text-danger"></small> <!-- Error message will appear here -->
                </div>
                <!-- Image Preview Section -->
                <div id="imagePreviewContainer" class="mt-3" style="display:none;">
                    <img id="imagePreview" src="" alt="Image Preview" style="width: 200px; cursor: pointer;"
                        onclick="openModal()">
                    <!-- Remove button next to preview -->
                    <button type="button" id="removeBtn" class="btn btn-danger" onclick="removeImage()">Remove</button>
                </div>

                <div class="form-group">
                    <label for="price">Price</label>
                    <input type="text" class="form-control" name="price" id="price">
                </div>

                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" class="form-control" name="title" id="title">
                </div>

                <div class="form-group">
                    <label for="brand_logo">Brand Logo <small>(1118x629)</small></label>
                    <input type="file" class="form-control" name="brand_logo" id="brand_logo"
                        onchange="previewImage2(event, 1118, 629)">
                    <small id="imgError2" class="text-danger"></small> <!-- Error message will appear here -->
                </div>
                <!-- Image Preview Section -->
                <div id="imagePreviewContainer2" class="mt-3" style="display:none;">
                    <img id="imagePreview2" src="" alt="Image Preview" style="width: 200px; cursor: pointer;"
                        onclick="openModal2()">
                    <button type="button" id="removeBtn2" class="btn btn-danger"
                        onclick="removeImage2()">Remove</button>
                </div>




                <button type="submit" class="btn btn-primary" id="submitBtn">Create Spotlight</button>
            </form>
        </div>
    </div>

    <div class="card" style="margin-top: 20px;">
        <div class="card-body">
            <!-- Data Table Section for Existing Banners -->
            <div class="mt-5">
                <h2>Existing Spotlights</h2>
                <table id="spotlightTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>S.no</th>
                            <th>Image</th>
                            <th>Shop Name</th>
                            <th>Price</th>
                            <th>Title</th>
                            <th>Brand Logo</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 0; @endphp
                        <!-- Loop through the spotlights and display them in the table -->
                        @foreach ($spotlights as $spotlight)
                            <tr>
                                <td>{{ ++$no }}</td>
                                <td>
                                    <a href="{{ asset('spotlightimages/' . $spotlight->background_image) }}"
                                        target="_blank">
                                        <img src="{{ asset('spotlightimages/' . $spotlight->background_image) }}"
                                            alt="Spotlight Image" style="width: 100px;">
                                    </a>
                                </td>
                                <td>{{ ucfirst($spotlight->shop_name) }}</td>
                                <td>{{ ucfirst($spotlight->price) }}</td>
                                <td>{{ ucfirst($spotlight->title) }}</td>
                                <td>
                                    <a href="{{ asset('spotlightimages/' . $spotlight->brand_logo) }}"
                                        target="_blank">
                                        <img src="{{ asset('spotlightimages/' . $spotlight->brand_logo) }}"
                                            alt="Spotlight Image" style="width: 100px;">
                                    </a>
                                </td>
                                <td style="text-align: center;">
                                    <div
                                        style="display: flex; align-items: center; gap: 10px; justify-content: center;">
                                        <!-- Edit Button with Image -->
                                        <a href="{{ route('spotlight.edit', $spotlight->id) }}"
                                            style="display: inline-block;" class="btn btn-primary">
                                            <img src="http://3.7.112.78/bespoke/public/editDelete/edit.png"
                                                alt="Edit" style="width: 20px; height: 20px;filter: invert(1);">
                                        </a>

                                        <!-- Delete Button with Image -->
                                        <form action="{{ route('spotlight.destroy', $spotlight->id) }}"
                                            method="POST" class="delete-form" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="delete-btn btn btn-primary">
                                                <img src="http://3.7.112.78/bespoke/public/editDelete/trash.png"
                                                    alt="Delete" style="width: 20px; height: 20px;filter: invert(1);">
                                            </button>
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
    <!-- Include SweetAlert2 (Make sure this is included in your project) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#spotlightTable').DataTable();
        });

        // Disable submit button after form submission to prevent multiple submissions
        document.getElementById('spotlightForm').onsubmit = function() {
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

                        if (width !== 1600 || height !== 1600) {
                            errorContainer.innerText =
                                'Invalid dimensions. Please upload an image with dimensions 960x576.';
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

        // Use class selector instead of ID to support multiple delete buttons
        $(document).on('click', '.delete-btn', function(event) {
            event.preventDefault(); // Prevent default form submission
            const form = $(this).closest('.delete-form');

            // Use Swal.fire() instead of swal()
            Swal.fire({
                title: "Are you sure?",
                text: "This banner will be deleted permanently!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Yes, delete it!"
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script>
    <script>
        // Preview image for a specific input
        function previewImage2(event, expectedWidth, expectedHeight) {
            const file2 = event.target.files[0]; // Use unique variable `file2`
            const errorContainer2 = document.getElementById('imgError2'); // Unique error container
            errorContainer2.innerText = ''; // Clear previous error messages

            if (file2) {
                // Validate file type
                const validTypes2 = ['image/jpeg', 'image/png', 'image/jpg']; // Use `validTypes2`
                if (!validTypes2.includes(file2.type)) {
                    errorContainer2.innerText = 'Invalid file type. Please upload a JPEG or PNG image.';
                    event.target.value = ''; // Reset the input
                    return;
                }

                // Validate file size (max 2MB)
                const maxSize2 = 2 * 1024 * 1024; // Use `maxSize2`
                if (file2.size > maxSize2) {
                    errorContainer2.innerText = 'File size exceeds 2MB. Please upload a smaller image.';
                    event.target.value = ''; // Reset the input
                    return;
                }

                // Validate image dimensions
                const reader2 = new FileReader(); // Use `reader2`
                reader2.onload = function(e) {
                    const img2 = new Image(); // Use `img2`
                    img2.src = e.target.result;
                    img2.onload = function() {
                        if (img2.width !== expectedWidth || img2.height !== expectedHeight) {
                            errorContainer2.innerText =
                                `Invalid dimensions. Please upload an image with dimensions ${expectedWidth}x${expectedHeight}.`;
                            event.target.value = ''; // Reset the input
                            return;
                        }

                        // If valid, show the preview
                        const preview2 = document.getElementById('imagePreview2'); // Use `preview2`
                        preview2.src = e.target.result;
                        document.getElementById('imagePreviewContainer2').style.display = 'block';
                    };
                };
                reader2.readAsDataURL(file2); // Use `file2`
            }
        }

        // Remove the previewed image
        function removeImage2() {
            const input2 = document.getElementById('brand_logo'); // Use `input2`
            input2.value = ''; // Clear input
            const preview2 = document.getElementById('imagePreview2'); // Use `preview2`
            preview2.src = ''; // Clear preview
            document.getElementById('imagePreviewContainer2').style.display = 'none';
        }

        // Open the image in a modal
        function openModal2() {
            const preview2 = document.getElementById('imagePreview2'); // Use `preview2`
            const modalImage2 = document.getElementById('modalImage2'); // Use `modalImage2`
            modalImage2.src = preview2.src;

            const modal2 = new bootstrap.Modal(document.getElementById('imageModal2')); // Use `modal2`
            modal2.show();
        }
    </script>
    <script>
        document.getElementById('shop_name').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const vendorId = selectedOption.getAttribute('data-id');

            // Update the shop_id input field
            const shopIdInput = document.getElementById('shop_id');
            shopIdInput.value = vendorId || ''; // Set the value or clear it if no vendorId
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
