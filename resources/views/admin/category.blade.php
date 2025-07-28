@include('layout.header')



<div class="container my-4">

    <h1 style="margin-top: 10px; font-size: 24px;">Add Category</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Category</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('categories.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label for="category_type" class="form-label">Category Type</label>
                    <select class="form-control" name="category_type" id="category_type" required>
                        <option value="">Select</option>
                        <option value="1">Mens Wear</option>
                        <option value="2">Women Wear</option>
                        <option value="3">Kids Wear</option>
                        <option value="4">Unisex Wear</option>
                    </select>
                    @error('name')
                    <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>


                <div class="mb-3">
                    <label for="category_name" class="form-label">Category Name</label>
                    <input type="text" id="category_name" name="category_name" class="form-control" required>
                    @error('name')
                    <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="img_path" class="form-label">Category Image <small>(720x851)</small></label>
                    <input type="file" id="img_path" name="img_path" class="form-control" onchange="previewImage(event)">
                    <div id="imgError" class="text-danger mt-2"></div>
                </div>

                <!-- Image Preview Section -->
                <div id="imagePreviewContainer" class="mt-3" style="display:none;">
                    <img id="imagePreview" src="" alt="Image Preview" style="width: 200px; cursor: pointer;">
                    <button type="button" class="btn btn-danger mt-2" onclick="removeImage()">Remove</button>
                </div>

                <button type="submit" class="btn btn-primary" id="submitBtn">Add Category</button>
            </form>
        </div>
    </div>

    <br>
    <br>

    <div class="card">
        <div class="card-body">
            <h2 class="mb-4">Category List</h2>
            <button id="downloadExcel" class="btn btn-success mb-4">Download Excel</button>

            <table class="table table-striped table-bordered" id="usersTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category Type</th>
                        <th>Category Name</th>
                        <th>Image</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $sno = 0; ?>
                    @foreach($categories as $category)
                    <?php $sno++; ?>
                    <tr>
                        <td>{{ $sno }}</td>
                        <td>
                            @switch($category->type)
                            @case(1)
                            Mens Wear
                            @break
                            @case(2)
                            Women Wear
                            @break
                            @case(3)
                            Kids Wear
                            @break
                            @case(4)
                            Unisex Wear
                            @break
                            @default
                            Unknown Category
                            @endswitch
                        </td>
                        <td>{{ $category->name }}</td>
                        <td> <img src="{{ asset('storage/' . $category->img_path) }}" alt="Category Image" width="100"></td>
                        <td>
                            <a href="{{ route('categories.edit', $category) }}" class="btn btn-primary"><img src="http://3.7.112.78/bespoke/public/editDelete/edit.png" style="width: 20px; height: 20px;filter: invert(1);"></a>
                            <form action="{{ route('categories.destroy', $category) }}" method="POST"
                                style="display:inline;" id="delete-form-{{ $category->id }}">
                                @csrf
                                @method('DELETE')
                                <button type="button" class="btn btn-primary" 
                                    onclick="confirmDelete({{ $category->id }})" ><img src="http://3.7.112.78/bespoke/public/editDelete/trash.png" style="width: 20px; height: 20px;filter: invert(1);">
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>

            </table>
        </div>
    </div>

</div>


@include('layout.footer')

<!-- Add SweetAlert2 CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // Initialize DataTable
    $(document).ready(function() {
        $('#usersTable').DataTable();
    });

    // Disable submit button after form submission to prevent multiple submissions
    document.getElementById('usersTable').onsubmit = function() {
        document.getElementById('submitBtn').disabled = true;
        document.getElementById('submitBtn').innerText = 'Submitting...';
    };

    function confirmDelete(categoryId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This will delete the category!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'No, cancel!',
        }).then((result) => {
            if (result.isConfirmed) {
                // Submit the form if confirmed
                document.getElementById('delete-form-' + categoryId).submit();
            }
        });
    }
</script>
<script>
    function previewImage(event) {
        const file = event.target.files[0];
        const errorContainer = document.getElementById('imgError');
        const previewContainer = document.getElementById('imagePreviewContainer');
        const previewImage = document.getElementById('imagePreview');

        // Clear previous errors and hide preview
        errorContainer.innerText = '';
        previewContainer.style.display = 'none';

        if (file) {
            const validTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            const maxSize = 2 * 1024 * 1024; // 2MB

            // Validate file type
            if (!validTypes.includes(file.type)) {
                errorContainer.innerText = 'Invalid file type. Please upload a JPEG or PNG image.';
                event.target.value = '';
                return;
            }

            // Validate file size
            if (file.size > maxSize) {
                errorContainer.innerText = 'File size exceeds 2MB. Please upload a smaller image.';
                event.target.value = '';
                return;
            }

            // Validate dimensions
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.src = e.target.result;

                img.onload = function() {
                    if (img.width !== 720 || img.height !== 851) {
                        errorContainer.innerText = 'Invalid dimensions. Please upload an image with dimensions 720x851.';
                        event.target.value = '';
                        return;
                    }

                    // Show preview if valid
                    previewImage.src = e.target.result;
                    previewContainer.style.display = 'block';
                };
            };
            reader.readAsDataURL(file);
        }
    }

    // Remove image preview and reset file input
    function removeImage() {
        const fileInput = document.getElementById('img_path');
        const previewContainer = document.getElementById('imagePreviewContainer');
        const previewImage = document.getElementById('imagePreview');

        fileInput.value = '';
        previewImage.src = '';
        previewContainer.style.display = 'none';
    }
</script>