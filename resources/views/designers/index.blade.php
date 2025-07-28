@include('layout.header')

<div class="container">

    <h1 style="margin-top: 10px; font-size: 24px;">Add Top Designer</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Top Designer</a></li>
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



    <!-- Banner Creation Form -->
    <!-- Updated Form -->
    <div class="card">
        <div class="card-body">
            <form action="{{route('designer.store')}}" method="POST" enctype="multipart/form-data" id="designerForm">
                @csrf

                <div class="form-group">
                    <label for="designer_name">Designer Name</label>
                    <select name="designer_id" id="designer_id" class="form-control" required onchange="updateDesignerDetails(event)">
                        <option value="">--Select--</option>
                        @foreach($vendordetails as $vendor)
                        <option value="{{ $vendor->id }}" data-name="{{ $vendor->username }}" data-img-path="{{ $vendor->img_path ?? '' }}">
                            {{ $vendor->username }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Hidden fields for storing id and name -->
                <input type="hidden" name="designer_name" id="designer_name_hidden">

                <div class="form-group">
                    <label class="form-label" for="img_path">Designer Image <small>(449x449)</small></label>
                    <input type="file" name="img_path" class="form-control" id="imgInput" required onchange="previewImage(event)">
                    <small id="imgError" class="text-danger"></small> <!-- Error message will appear here -->
                </div>

                <div class="form-group">
                    <label class="form-label" for="designer_title">Designer Title</label>
                    <input type="text" class="form-control" name="designer_title" id="designer_title">
                </div>

                <div class="form-group">
                    <label class="form-label" for="designer_rating">Designer Rating</label>
                    <input type="text" class="form-control" name="designer_rating" id="designer_rating">
                </div>

                <!-- Image Preview Section -->
                <div id="imagePreviewContainer" class="mt-3" style="display:none;">
                    <img id="imagePreview" src="" alt="Image Preview" style="width: 200px; cursor: pointer;" onclick="openModal()">
                    <button type="button" id="removeBtn" class="btn btn-danger" onclick="removeImage()">Remove</button>
                </div>

                <button type="submit" class="btn btn-primary" id="submitBtn">Add Designers</button>
            </form>
        </div>
    </div>

    <div class="card" style="margin-top: 20px;">
        <div class="card-body">
            <!-- Data Table Section for Existing Banners -->
            <div class="mt-5">
                <h2>Existing Designer</h2>
                <table id="DesignerTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>S.no</th>
                            <th>Designer Image</th>
                            <th>Designer Name</th>
                            <th>Designer Title</th>
                            <th>Designer Rating</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 0; @endphp
                        <!-- Loop through the spotlights and display them in the table -->
                        @foreach($designers as $designer)
                        <tr>
                            <td>{{ ++$no }}</td>
                            <td>
                                <a href="{{ asset('designerimages/' . $designer->designer_image) }}" target="_blank">
                                    <img src="{{ asset('designerimages/' . $designer->designer_image) }}" alt="Spotlight Image"
                                        style="width: 100px;">
                                </a>
                            </td>
                            <td>{{ ucfirst($designer->designer_name) }}</td>
                            <td>{{ ucfirst($designer->designer_title) }}</td>
                            <td>{{ ucfirst($designer->designer_rating) }}</td>


                            <td style="text-align: center;">
                                <div style="display: flex; align-items: center; gap: 10px; justify-content: center;">
                                    <!-- Edit Button with Image -->
                                    <a href="{{ route('designer.edit', $designer->id) }}" class="btn btn-primary" style="display: inline-block;">
                                        <img src="http://3.7.112.78/bespoke/public/editDelete/edit.png" alt="Edit" style="width: 20px; height: 20px;filter: invert(1);">
                                    </a>
                            
                                    <!-- Delete Button with Image -->
                                    <form action="{{ route('designer.delete', $designer->id) }}" method="POST" class="delete-form" id="delete-form-{{ $designer->id }}" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-primary" onclick="confirmDelete({{ $designer->id }})">
                                            <img src="http://3.7.112.78/bespoke/public/editDelete/trash.png" alt="Delete" style="width: 20px; height: 20px;filter: invert(1);">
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

    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#DesignerTable').DataTable();
        });

        // Disable submit button after form submission to prevent multiple submissions
        document.getElementById('DesignerTable').onsubmit = function() {
            document.getElementById('submitBtn').disabled = true;
            document.getElementById('submitBtn').innerText = 'Submitting...';
        };

        function confirmDelete(designerId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This will mark the designer as deleted!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'No, cancel!',
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit the form if confirmed
                    document.getElementById('delete-form-' + designerId).submit();
                }
            });
        }
    </script>
    <script>
        function updateDesignerDetails(event) {
            const selectedOption = event.target.options[event.target.selectedIndex];
            const designerName = selectedOption.getAttribute('data-name');

            // Update the hidden input field with the name
            document.getElementById('designer_name_hidden').value = designerName;
        }
        // Load vendor image on designer selection
        function loadVendorImage(event) {
            const selectedOption = event.target.options[event.target.selectedIndex];
            const imgPath = selectedOption.getAttribute('data-img-path');
            const imagePreview = document.getElementById('imagePreview');
            const imagePreviewContainer = document.getElementById('imagePreviewContainer');

            if (imgPath) {
                // Set the image preview to the vendor's image
                imagePreview.src = imgPath;
                imagePreviewContainer.style.display = 'block';
                document.getElementById('imgInput').value = ''; // Clear manual upload input
            } else {
                // Hide preview if no image is associated with the vendor
                imagePreview.src = '';
                imagePreviewContainer.style.display = 'none';
            }
        }

        // Preview image before uploading
        function previewImage(event) {
            const file = event.target.files[0];
            const errorContainer = document.getElementById('imgError');

            // Clear any previous error messages
            errorContainer.innerText = '';

            if (file) {
                const validTypes = ['image/jpeg', 'image/png', 'image/jpg'];
                const maxSize = 2 * 1024 * 1024;

                // File type and size validation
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

                // Read and preview the uploaded image
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = new Image();
                    img.src = e.target.result;
                    img.onload = function() {
                        if (img.width !== 449 || img.height !== 449) {
                            errorContainer.innerText = 'Invalid dimensions. Please upload an image with dimensions 960x576.';
                            event.target.value = '';
                            return;
                        }

                        // Show the preview
                        document.getElementById('imagePreview').src = e.target.result;
                        document.getElementById('imagePreviewContainer').style.display = 'block';
                    };
                };
                reader.readAsDataURL(file);
            }
        }

        // Remove image preview and reset file input
        function removeImage() {
            document.getElementById('imgInput').value = '';
            document.getElementById('imagePreview').src = '';
            document.getElementById('imagePreviewContainer').style.display = 'none';
        }
    </script>