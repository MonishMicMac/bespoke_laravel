@include('layout.header')

<div class="container">
 
    <h1 style="margin-top: 10px; font-size: 24px;">View Product</h1>

<nav aria-label="breadcrumb" style="margin-bottom: 15px;">
    <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
        <li style="display: inline;"><a href="#">Report</a></li>
        <li style="display: inline;">&gt;</li>
        <li style="display: inline;"><a href="#">View Product</a></li>
    </ul>
</nav>

<div class="card">
    <div class="card-body">
    <form id="filterForm" method="GET">

@csrf

<!-- Display global error messages (optional) -->
@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row mb-3">
    <div class="col-md-6">
        <label for="vendor" class="form-label">Select Vendor</label>
        <select class="form-control select2" id="vendor" name="vendor" required>
            <option value="">-- Select a Vendor --</option>
            @foreach ($vendor as $v)
                <option value="{{ $v->id }}">{{ $v->shop_name }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-6">
        <label for="category" class="form-label">Select Category</label>
        <select class="form-control select2" id="category" name="category" required>
            <option value="">-- Select a Category --</option>
            @foreach ($category as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <label for="subcategory" class="form-label">Select Subcategory</label>
        <select class="form-control select2" id="subcategory" name="subcategory" required>
            <option value="">-- Select a Subcategory --</option>
        </select>
    </div>



    <div class="col-md-6">
        <label for="from_date" class="form-label">From Date</label>
        <input type="date" class="form-control @error('from_date') is-invalid @enderror" id="from_date"
            name="from_date" value="{{ old('from_date') }}">
        @error('from_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <label for="expire_date" class="form-label">To Date</label>
        <input type="date" class="form-control @error('expire_date') is-invalid @enderror" id="expire_date"
            name="expire_date" value="{{ old('expire_date') }}">
        @error('expire_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

</div>

<button type="submit" class="btn btn-primary">Product View</button>
</form>

    </div>
</div>
 

<div class="card" style="margin-top: 20px;">
    <div class="card-body">
    <table id="productTable" class="table table-striped table-bordered">
        <thead>
            <tr>
                <th>Product Name</th>
                <th>Category</th>
                <th>Subcategory</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <!-- Rows will be appended here dynamically -->
        </tbody>
    </table>
    </div>
</div>
    



    <!-- Modal to show product details -->
    <div class="modal fade" id="productDetailsModal" tabindex="-1" aria-labelledby="productDetailsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header text-white">
                    <h5 class="modal-title" id="productDetailsModalLabel"><i class="bi bi-box"></i> Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <img id="productImage" src="https://via.placeholder.com/150"
                                class="img-fluid rounded shadow-sm" alt="Product Image">
                        </div>
                        <div class="col-md-8">
                            <p><strong>Product Name:</strong> <span id="productName" class="text-muted"></span></p>
                            <p><strong>Category:</strong> <span id="productCategory" class="text-muted"></span></p>
                            <p><strong>Subcategory:</strong> <span id="productSubcategory" class="text-muted"></span>
                            </p>
                            <p><strong>Created At:</strong> <span id="productCreatedAt" class="text-muted"></span></p>
                            <p><strong>Price:</strong> <span id="productPrice" class="fw-bold text-success"></span></p>
                            <p><strong>Actual Price:</strong> <span id="productActualPrice" class="text-muted"></span>
                            </p>
                            <p><strong>Gender:</strong> <span id="productGender" class="text-muted"></span></p>
                            <p><strong>Description:</strong> <span id="productDescription" class="text-muted"></span>
                            </p>

                            <p><strong>Vendor</strong> <span id="productVendor" class="text-muted"></span></p>



                        </div>

                    </div>

                    <!-- Product Images -->
                    <h5 class="mt-4">Product Images</h5>
                    <div id="productImages"></div>

                    <!-- Addons -->
                    <h5 class="mt-4">Addons</h5>
                    <table class="table table-striped table-bordered" id="addonsTable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Price</th>
                                <th>Images</th>
                            </tr>
                        </thead>
                        <tbody id="productAddons"></tbody>
                    </table>

                    <!-- Product Sizes -->
                    <h5 class="mt-4">Product Sizes</h5>
                    <table class="table table-striped table-bordered" id="sizesTable">
                        <thead>
                            <tr>
                                <th>Size</th>
                                <th>Detail Name</th>
                                <th>Size Inches</th>
                            </tr>
                        </thead>
                        <tbody id="productSizes"></tbody>
                    </table>


                    <h5 class="mt-4">Product Materials</h5>
                    <table class="table table-striped table-bordered" id="materialsTable">
                        <thead>
                            <tr>
                                <th>Material Name</th>
                                <th>Price</th>
                                <th>Image</th>
                            </tr>
                        </thead>
                        <tbody id="productMaterials"></tbody>
                    </table>


                    <h5 class="mt-4 text-primary">Product Info</h5>
                    <table class="table table-striped table-bordered" id="infoTable">
                        <thead>
                            <tr>
                                <th>Details Name</th>
                                <th>Details Value</th>
                            </tr>
                        </thead>
                        <tbody id="productInfo"></tbody>
                    </table>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>






</div>

@include('layout.footer')
<script src="https://cdn.jsdelivr.net/npm/exceljs/dist/exceljs.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        // When the category is changed
        $('#category').change(function() {
            var categoryId = $(this).val();

            // Check if a category is selected
            if (categoryId) {
                // Send the AJAX request
                $.ajax({
                    url: '{{ route('get.subcategory') }}',
                    type: 'GET',
                    data: {
                        category_id: categoryId
                    },
                    success: function(response) {
                        // Clear the subcategory select box
                        $('#subcategory').empty();

                        // Add a default option
                        $('#subcategory').append(
                            '<option value="">-- Select a Subcategory --</option>');

                        // Append the subcategories to the select box
                        $.each(response, function(index, subcategory) {
                            $('#subcategory').append('<option value="' + subcategory
                                .id + '">' + subcategory.name + '</option>');
                        });

                        // Reinitialize select2 (if you are using it)
                        $('#subcategory').select2();
                    }
                });
            } else {
                // If no category is selected, clear the subcategory dropdown
                $('#subcategory').empty();
                $('#subcategory').append('<option value="">-- Select a Subcategory --</option>');
            }
        });

        // Handle form submission with AJAX
        $('#filterForm').submit(function(e) {
            e.preventDefault(); // Prevent the form from submitting normally

            var formData = $(this).serialize(); // Serialize the form data

            $.ajax({
                url: '{{ route('product.filter') }}',
                type: 'GET', // Make sure this is GET
                data: formData,
                success: function(response) {
                    var products = response.products;
                    var tableBody = $('#productTable tbody');
                    tableBody.empty(); // Clear the existing table rows

                    // Destroy the existing DataTable instance if it exists
                    if ($.fn.dataTable.isDataTable('#productTable')) {
                        $('#productTable').DataTable().clear().destroy();
                    }

                    if (products.length > 0) {
                        products.forEach(function(product) {
                            tableBody.append(
                                '<tr>' +
                                '<td>' + product.product_name + '</td>' +
                                '<td>' + (product.category ? product.category
                                    .name : 'N/A') + '</td>' +
                                '<td>' + (product.subcategory ? product
                                    .subcategory.name : 'N/A') + '</td>' +
                                '<td>' + new Date(product.created_at)
                                .toLocaleDateString() + '</td>' +
                                '<td class="d-flex justify-content-start">' +
                                '<button class="btn btn-primary btn-sm mr-2 view-details" data-product-id="' +
                                product.id + '">' +
                                ' View Details' +
                                '</button>' +
                                '<button class="btn btn-primary btn-sm delete-product" data-product-id="' +
                                product.id + '">' +
                                '  <img src="http://3.7.112.78/bespoke/public/editDelete/trash.png" ' +
                                'style="width: 20px; height: 20px;filter: invert(1);">' +
                                '</button>' +
                                '</td>' +

                                '</tr>'
                            );
                        });

                        // Reinitialize DataTable after populating the rows
                        $('#productTable').DataTable({
                            paging: true,
                            searching: true,
                            ordering: true,
                            pageLength: 10, // Number of rows per page
                            language: {
                                search: "Filter records:"
                            }
                        });
                    } else {
                        tableBody.append(
                            '<tr><td colspan="5">No products found.</td></tr>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error:', error);
                }
            });
        });

        $(document).ready(function() {
            // Initialize DataTable on page load
            $('#productTable').DataTable({
                paging: true,
                searching: true,
                ordering: true,
                pageLength: 10, // Number of rows per page
                language: {
                    search: "Filter records:"
                }
            });
        });

        $(document).on('click', '.view-details', function() {
            var productId = $(this).data('product-id');
            var baseUrl = '{{ url('/') }}';
            var url = baseUrl + '/product/details/' + productId;

            $.ajax({
                url: url,
                type: 'GET',
                success: function(response) {
                    console.log(response); // Debugging

                    if (response && response.product) {
                        // Populate modal fields
                        $('#productName').text(response.product.product_name || 'N/A');
                        $('#productCategory').text(response.product.category ? response
                            .product.category.name : 'N/A');
                        $('#productSubcategory').text(response.product.subcategory ?
                            response.product.subcategory.name : 'N/A');
                        $('#productCreatedAt').text(new Date(response.product.created_at)
                            .toLocaleDateString() || 'N/A');
                        $('#productPrice').text(response.product.offer_price ? '₹' +
                            response.product.offer_price : 'N/A');
                        $('#productActualPrice').text(response.product.actual_price ? '₹' +
                            response.product.actual_price : 'N/A');
                        $('#productGender').text(response.product.gender || 'N/A');
                        $('#productDescription').text(response.product.description ||
                            'No description available.');

                        // Display vendor name
                        $('#productVendor').text(response.product.vendor ? response.product
                            .vendor.username : 'N/A');

                        // Populate product image
                        if (response.product.images && response.product.images.length > 0) {
                            $('#productImage').attr('src', baseUrl + response.product
                                .main_image);
                        } else {
                            $('#productImage').attr('src',
                                'https://via.placeholder.com/150');
                        }

                        // Display product images with anchor tags to open in a new window
                        var imagesHtml = '';
                        if (response.product.images) {
                            response.product.images.forEach(function(image) {
                                imagesHtml += '<a href="' + baseUrl + image
                                    .image_url + '" target="_blank">';
                                imagesHtml += '<img src="' + baseUrl + image
                                    .image_url +
                                    '" class="img-fluid rounded shadow-sm" alt="Product Image" width="100">';
                                imagesHtml += '</a>';
                            });
                        }
                        $('#productImages').html(imagesHtml);

                        // Display addons in table
                        var addonsHtml = '';
                        if (response.product.addons && response.product.addons.length > 0) {
                            response.product.addons.forEach(function(addon) {
                                addonsHtml += '<tr>';
                                addonsHtml += '<td>' + addon.name + '</td>';
                                addonsHtml += '<td>₹' + addon.amount + '</td>';

                                // Display addon images with anchor tags to open in a new window
                                var addonImages = '';
                                if (addon.addon_images && addon.addon_images
                                    .length > 0) {
                                    addon.addon_images.forEach(function(
                                        addonImage) {
                                        if (addonImage.images) {
                                            addonImages += '<a href="' +
                                                baseUrl + addonImage
                                                .images +
                                                '" target="_blank">';
                                            addonImages += '<img src="' +
                                                baseUrl + addonImage
                                                .images +
                                                '" class="img-fluid rounded shadow-sm" alt="Addon Image" width="50">';
                                            addonImages += '</a>';
                                        } else {
                                            addonImages +=
                                                '<p>No Image</p>';
                                        }
                                    });
                                } else {
                                    addonImages = '<p>No Images</p>';
                                }
                                addonsHtml += '<td>' + addonImages + '</td>';
                                addonsHtml += '</tr>';
                            });
                        }
                        $('#productAddons').html(addonsHtml);

                        // Display product sizes in table
                        var sizesHtml = '';
                        if (response.product.product_sizes && response.product.product_sizes
                            .length > 0) {
                            var groupedSizes = {};

                            // Group sizes by size name (e.g., "S", "M")
                            response.product.product_sizes.forEach(function(size) {
                                if (!groupedSizes[size.size]) {
                                    groupedSizes[size.size] = [];
                                }
                                groupedSizes[size.size].push({
                                    detail_name: size.detail_name,
                                    details_value: size.details_value
                                });
                            });

                            // Generate table rows with grouped sizes
                            Object.keys(groupedSizes).forEach(function(size) {
                                var firstRow = true;
                                groupedSizes[size].forEach(function(detail) {
                                    sizesHtml += '<tr>';
                                    if (firstRow) {
                                        sizesHtml += '<td rowspan="' +
                                            groupedSizes[size].length +
                                            '">' + size + '</td>';
                                        firstRow = false;
                                    }
                                    sizesHtml += '<td>' + detail
                                        .detail_name + '</td>';
                                    sizesHtml += '<td>' + detail
                                        .details_value + ' Inches</td>';
                                    sizesHtml += '</tr>';
                                });
                            });
                        }

                        $('#productSizes').html(sizesHtml);



                        var materialsHtml = '';
                        if (response.product.materials && response.product.materials
                            .length > 0) {
                            response.product.materials.forEach(function(material) {
                                materialsHtml += '<tr>';
                                materialsHtml += '<td>' + material.material_name +
                                    '</td>';
                                materialsHtml += '<td>₹' + material.price +
                                    '</td>';

                                    console.log(material.img_path)
                                    if (material.img_path) {
            let imageUrl = baseUrl + material.img_path;
            materialsHtml += '<td><a href="' + imageUrl + '" target="_blank">';
            materialsHtml += '<img src="' + imageUrl + '" class="img-fluid rounded shadow-sm" width="50">';
            materialsHtml += '</a></td>';
        } else {
                                    materialsHtml += '<td>No Image</td>';
                                }

                                materialsHtml += '</tr>';
                            });
                        } else {
                            materialsHtml =
                                '<tr><td colspan="3">No materials available.</td></tr>';
                        }

                        $('#productMaterials').html(materialsHtml);



                        var infoHtml = '';
                        if (response.product.product_info && response.product.product_info
                            .length > 0) {
                            response.product.product_info.forEach(function(info) {
                                infoHtml += '<tr>';
                                infoHtml += '<td>' + info.details_name + '</td>';
                                infoHtml += '<td>' + info.details_value + '</td>';
                                infoHtml += '</tr>';
                            });
                        } else {
                            infoHtml =
                                '<tr><td colspan="2">No product info available.</td></tr>';
                        }
                        $('#productInfo').html(infoHtml);


                        // Show the modal
                        var modal = new bootstrap.Modal(document.getElementById(
                            'productDetailsModal'));
                        modal.show();
                    } else {
                        console.error('Invalid response structure:', response);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error fetching product details:', error);
                }
            });
        });

        // Add this script after populating the table
        $(document).on('click', '.btn-sm[data-product-id]', function() {
            const button = $(this);
            const productId = button.data('product-id');

            // Check if the button clicked is the Delete button
            if (button.text().trim() === "Delete") {
                Swal.fire({
                    title: 'Are you sure?',
                    text: "This action will delete the product permanently.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Perform the delete action
                        $.ajax({
                            url: `/bespoke/public/product/delete/${productId}`, // Adjust the API endpoint
                            method: 'GET',
                            success: function(response) {
                                Swal.fire(
                                    'Deleted!',
                                    'The product has been deleted.',
                                    'success'
                                );

                                // Optionally, refresh the table or remove the deleted row
                                button.closest('tr').remove();
                            },
                            error: function(xhr) {
                                Swal.fire(
                                    'Error!',
                                    'There was a problem deleting the product.',
                                    'error'
                                );
                            }
                        });
                    }
                });
            }
        });


    });
</script>
