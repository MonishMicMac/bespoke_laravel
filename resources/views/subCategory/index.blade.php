@include('layout.header')

<div class="container">

    <h1 style="margin-top: 10px; font-size: 24px;">Add Sub Category</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Sub Category</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <!-- Subcategory creation form -->
            <form action="{{ route('subcategories.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="name" class="form-label">Subcategory Name</label>
                    <input type="text" class="form-control" id="name" name="name" required>
                </div>

                <div class="mb-3">
                    <label for="category_type" class="form-label">Category Type</label>
                    <select class="form-control" id="category_type" name="category_type" required onchange="updateCategoryDropdown()">
                        <option value="">Select Category</option>
                        <!-- Render unique category types -->
                        @foreach ($categories->unique('type') as $category)
                        <option value="{{ $category->type }}">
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
                    <label for="img_path" class="form-label">Image <small>(1000x1000)</small></label>
                    <input type="file" class="form-control" id="img_path" name="img_path" accept="image/*" onchange="previewImage(event)">
                    <div id="imgError" class="text-danger mt-2"></div>

                    <!-- Image preview container -->
                    <div id="imagePreviewContainer" class="mt-3" style="display:none;">
                        <img id="imagePreview" src="" alt="Image Preview" class="img-thumbnail" style="max-width: 150px;">
                        <button type="button" class="btn btn-danger mt-2" onclick="removeImage()">Remove</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Submit</button>
            </form>

        </div>
    </div>

    <div class="card" style="margin-top:20px;">
        <div class="card-body">
            <h3 class="mt-4">Subcategories List</h3>
            <!-- List of subcategories -->
            <button class="btn btn-success mb-4" id="downloadExcelBtn">Download Excel</button>

            <table id="usersTable" class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category Type</th>
                        <th>Category</th>
                        <th>Subcategory Name</th>
                        <th>Image</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sno = 1;
                    ?>
                    @foreach ($subcategories as $subcategory)
                    <tr>
                        <td>{{ $sno++ }}</td>
                        <td>
                            @if ($subcategory->category->type == 1)
                            Mens Wear
                            @elseif ($subcategory->category->type == 2)
                            Women Wear
                            @elseif ($subcategory->category->type == 3)
                            Kids Wear
                            @elseif ($subcategory->category->type == 4)
                            Unisex Wear
                            @else
                            N/A
                            @endif
                        </td>
                        <td>{{ $subcategory->category->name }}</td>
                        <td>{{ $subcategory->name }}</td>
                        <td><img src="{{ asset('storage/'.$subcategory->img_path) }}" alt="Subcategory Image" width="100">
                        </td>
                        <td style="text-align: center;">
                            <div style="display: flex; align-items: center; gap: 10px; justify-content: center;">
                                <!-- Edit Button -->
                                <a href="{{ route('subcategories.edit', $subcategory->id) }}" class="btn btn-primary" style="display: flex; align-items: center;">
                                    <img src="http://3.7.112.78/bespoke/public/editDelete/edit.png" style="width: 20px; height: 20px;filter: invert(1);">
                                </a>
                        
                                <!-- Delete Button -->
                                <form action="{{ route('subcategories.destroy', $subcategory->id) }}" method="POST" class="delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-primary" style="display: flex; align-items: center;">
                                        <img src="http://3.7.112.78/bespoke/public/editDelete/trash.png" style="width: 20px; height: 20px;filter: invert(1);">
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

@include('layout.footer')

<script>
    // Passing categories from PHP to JavaScript
    const categories = @json($categories);

    // Function to update category dropdown based on selected category type
    function updateCategoryDropdown() {
        const categoryType = document.getElementById('category_type').value;
        const categoryIdDropdown = document.getElementById('category_id');

        // Clear existing options
        categoryIdDropdown.innerHTML = '<option value="">Select Category</option>';

        // Filter categories based on the selected category type
        const filteredCategories = categories.filter(category => category.type == categoryType);

        // Populate category dropdown with filtered options
        filteredCategories.forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            categoryIdDropdown.appendChild(option);
        });
    }

    // Initialize the category dropdown on page load
    document.addEventListener('DOMContentLoaded', function() {
        updateCategoryDropdown(); // Ensure category dropdown is populated based on the initial category type
    });
</script>
<script>
    function previewImage(event) {
        const file = event.target.files[0];
        const errorContainer = document.getElementById('imgError');
        const previewContainer = document.getElementById('imagePreviewContainer');
        const previewImage = document.getElementById('imagePreview');

        // Clear any previous errors and hide preview
        errorContainer.innerText = '';
        previewContainer.style.display = 'none';

        if (file) {
            const validTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            const maxSize = 2 * 1024 * 1024; // 2MB

            // Validate file type
            if (!validTypes.includes(file.type)) {
                errorContainer.innerText = 'Invalid file type. Please upload a JPEG or PNG image.';
                event.target.value = ''; // Clear the input
                return;
            }

            // Validate file size
            if (file.size > maxSize) {
                errorContainer.innerText = 'File size exceeds 2MB. Please upload a smaller image.';
                event.target.value = ''; // Clear the input
                return;
            }

            // Validate dimensions
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.src = e.target.result;

                img.onload = function() {
                    if (img.width !== 1000 || img.height !== 1000) {
                        errorContainer.innerText = 'Invalid dimensions. Please upload an image with dimensions 1000x1000.';
                        event.target.value = ''; // Clear the input
                        return;
                    }

                    // If valid, show the preview
                    previewImage.src = e.target.result;
                    previewContainer.style.display = 'block';
                };
            };

            reader.readAsDataURL(file);
        }
    }

    function removeImage() {
        const fileInput = document.getElementById('img_path');
        const previewContainer = document.getElementById('imagePreviewContainer');
        const previewImage = document.getElementById('imagePreview');
        const errorContainer = document.getElementById('imgError');

        // Clear input and preview
        fileInput.value = '';
        previewContainer.style.display = 'none';
        previewImage.src = '';
        errorContainer.innerText = '';
    }
</script>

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
    document.addEventListener('DOMContentLoaded', function() {
        // Add click event listener to all delete buttons
        document.querySelectorAll('.delete-btn').forEach(function(button) {
            button.addEventListener('click', function() {
                const form = this.closest('form'); // Get the form associated with this button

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
        });
    });
</script>