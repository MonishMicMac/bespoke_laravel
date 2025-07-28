@include('layout.header')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div class="container mt-4">

    <h1 style="margin-top: 10px; font-size: 24px;">Order List</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Report</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Order List</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <form id="filterForm" method="GET" action="">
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
                        <label for="from_date" class="form-label">From Date</label>
                        <input type="date" class="form-control @error('from_date') is-invalid @enderror"
                            id="from_date" name="from_date" value="{{ old('from_date') }}">
                        @error('from_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="expire_date" class="form-label">To Date</label>
                        <input type="date" class="form-control @error('expire_date') is-invalid @enderror"
                            id="expire_date" name="expire_date" value="{{ old('expire_date') }}">
                        @error('expire_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Order View</button>
            </form>
        </div>
    </div>


    <!-- This will display the results -->
    <div id="orderResults"></div>

    <!-- Add jQuery and AJAX script -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <div class="card" style="margin-top: 20px;">
        <div class="card-body">
            <table class="table table-striped table-bordered" id="OrdersTable">
                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Order Id</th>
                        <th>User Name</th>
                        <th>Ordered Date</th>
                        <th>Order Amount</th>
                        <th>Payable Amount</th>
                        <th>Details</th> <!-- New column for Details -->
                    </tr>
                </thead>
                <tbody>
                    <!-- Table rows will be appended here dynamically -->
                </tbody>
            </table>
        </div>
    </div>


    <!-- Modal Structure -->
    <!-- Modal Structure -->
    <!-- Modal Structure -->
    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl"
            style="max-width: 100vw; height: 100vh; display: flex; align-items: center; justify-content: center; margin: auto;">
            <div class="modal-content" style="width: 100%; height: 100vh; border-radius: 0;">
                <div class="modal-header">
                    <h5 class="modal-title" id="orderDetailsModalLabel">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="height: calc(100vh - 120px); overflow-y: auto;">
                    <!-- Order Information -->
                    <h5>Order Information</h5>
                    <table class="table table-bordered">
                        <tbody>
                            <tr>
                                <th>Order ID</th>
                                <td id="modalOrderId"></td>
                            </tr>
                            <tr>
                                <th>Username</th>
                                <td id="modalUsername"></td>
                            </tr>
                            <tr>
                                <th>Email</th>
                                <td id="modalUserEmail"></td>
                            </tr>
                            <tr>
                                <th>Mobile</th>
                                <td id="modalUserMobile"></td>
                            </tr>
                            <tr>
                                <th>Order Date</th>
                                <td id="modalOrderDate"></td>
                            </tr>
                            <tr>
                                <th>Order Amount</th>
                                <td id="modalOrderAmount"></td>
                            </tr>
                            <tr>
                                <th>Discount Amount</th>
                                <td id="modalDiscountAmount"></td>
                            </tr>
                            <tr>
                                <th>Payable Amount</th>
                                <td id="modalPayableAmount"></td>
                            </tr>
                            <tr>
                                <th>Coupon Code</th>
                                <td id="modalCouponCode"></td>
                            </tr>
                            <tr>
                                <th>Order Status</th>
                                <td>
                                    <span id="modalOrderStatus"></span>
                                    <!-- Add the data-seller-id attribute here -->
                                    <button id="changeStatusBtn" class="btn btn-sm btn-primary"
                                        style="margin-left:10px;margin-bottom:10px;">Change Status</button>
                                    <select id="statusDropdown" style="display:none;width:25%;"
                                        class="form-control form-control-sm" data-order-id=''>
                                        <option value="0">Pending</option>
                                        <option value="1">Packed</option>
                                        <option value="2">Shipped</option>
                                        <option value="3">Delivered</option>
                                        <option value="4">Cancelled</option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Sale Orders Table -->
                    <h5 class="mt-4">Sale Orders</h5>
                    <div style="overflow-x: auto;scrollbar-color: #888 #f1f1f1;">
                        <table class="table table-striped table-bordered" id="DesignerTable" style="scrollbar-color: grey;">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>Seller Order Id</th>
                                    <th>Vendor</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Price with Quantity</th>
                                    <th>Addon Amount</th>
                                    <th>Material Name</th>
                                    <th>Material Amount</th>
                                    <th>Commission Percentage</th>
                                    <th>Total Amount</th>
                                    <th>Product Status</th>
                                    <th>Order Status</th>
                                    <th>Product Image</th>
                                </tr>
                            </thead>
                            <tbody id="saleOrdersTableBody">
                                <!-- Sale orders data will be dynamically inserted here -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>



    <!-- Addons Modal -->
    <div class="modal fade" id="addonsModal" tabindex="-1" aria-labelledby="addonsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content ">
                <div class="modal-header text-white">
                    <h5 class="modal-title" id="addonsModalLabel">Addons for <span id="addonProductName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-striped table-bordered" id="DesignerTable">
                        <thead class="table-secondary">
                            <tr>
                                <th>Addon Name</th>
                                <th>Addon Price</th>
                                <th>Addon Image</th>
                            </tr>
                        </thead>
                        <tbody id="addonDetailsTableBody">
                            <!-- Addon details will be dynamically inserted here -->
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer ">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>









</div>

@include('layout.footer')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/exceljs/dist/exceljs.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>


<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>


<!-- Include jQuery -->
<!-- Include jQuery FIRST -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Include DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">

<!-- Include DataTables JS AFTER jQuery -->
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>


<!-- Include Bootstrap JS (ensure this is AFTER jQuery) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<script>
     
    $(document).ready(function() {
        // Listen for form submission
        $('#filterForm').on('submit', function(e) {
            e.preventDefault(); // Prevent the default form submission

            // Gather the form data
            var formData = $(this).serialize();

            // Send the AJAX request to get the orders
            $.ajax({
                url: '/bespoke/public/get-orders',
                type: 'GET',
                data: formData,
                success: function(response) {
                    console.log(response); // Log the response to inspect the structure

                    // Check if response contains orders
                    if (response.status === 'true' && response.orders.length > 0) {
                        var orders = response.orders;
                        var output = '';

                        orders.forEach(function(order, index) {
                            output += '<tr>';
                            output += '<td>' + (index + 1) + '</td>';
                            output += '<td>' + order.order_id + '</td>';
                            output += '<td>' + (order.user ? order.user.username :
                                'N/A') + '</td>';
                            output += '<td>' + order.order_date + '</td>';
                            output += '<td>' + order.price + '</td>';
                            output += '<td>' + order.payable_price + '</td>';
                            output +=
                                '<td><button class="btn btn-primary btn-sm order-details" data-order-id="' +
                                order.order_id + '">View Details</button></td>';
                            output += '</tr>';
                        });

                        $('#OrdersTable tbody').html(
                            output); // Append the rows to the table
                    } else {
                        $('#OrdersTable tbody').html(
                            '<tr><td colspan="7">No orders found for the selected filters.</td></tr>'
                        );
                    }
                },
                error: function(xhr, status, error) {
                    console.log('Error: ' + error);
                    $('#OrdersTable tbody').html(
                        '<tr><td colspan="7">An error occurred while fetching the orders.</td></tr>'
                    );
                }
            });
        });

        // Event listener for the "View Details" button
        $(document).on('click', '.order-details', function() {
            var orderId = $(this).data('order-id');


            $.ajax({
                url: '/bespoke/public/get-fullorderDetails',
                type: 'GET',
                data: {
                    order_id: orderId
                },
                success: function(response) {
                    // console.log(response)
                    if (response.status === 'true') {
                        let order = response.order;

                


                        // Populate Order Details
                        $('#modalOrderId').text(order.order_id);
                        $('#modalUsername').text(order.user.username);
                        $('#modalUserEmail').text(order.user.email);
                        $('#modalUserMobile').text(order.user.mobile);
                        $('#modalOrderDate').text(order.order_date || 'N/A');
                        $('#modalOrderAmount').text(order.price + ".00");
                        $('#modalDiscountAmount').text(order.discount_amt);
                        $('#modalPayableAmount').text(order.payable_price);
                        $('#modalCouponCode').text(order.coupen_id || 'N/A');
                        $('#modalAdditionalInfo').text(order.additional_info || 'N/A');

                        // Add data-order-id to the select element
                        $('#statusDropdown').attr('data-order-id', order.order_id);

                        // Order Status Mapping
                        let statusLabels = {
                            "0": "Pending",
                            "1": "Packed",
                            "2": "Shipped",
                            "3": "Delivered",
                            "4": "Cancelled"
                        };




                        $('#modalOrderStatus').text(statusLabels[order.order_status] ||
                            "Unknown");

                        // Populate Sale Orders Table
                        let saleOrders = order.sale_orders;
                        let saleOrdersHTML = '';
                        saleOrders.forEach(function(saleOrder, index) {
                            let orderStatusText = "";

                            if (saleOrder.order_status == '0') {

                                orderStatusText = "Pending";
                            } else if (saleOrder.order_status == '1') {
                                orderStatusText = "Confirmed";
                            } else if (saleOrder.order_status == '2') {
                                orderStatusText = "Packed";
                            } else if (saleOrder.order_status == '3') {
                                orderStatusText = "Shipped";
                            } else if (saleOrder.order_status == '4') {
                                orderStatusText = "Cancelled";
                            } else if (saleOrder.order_status == '5') {
                                orderStatusText = "Delivered";
                            }
                            saleOrdersHTML += `
                        <tr>
                            <td>${saleOrder.product_name}</td>
                             <td>${saleOrder.seller_id}</td>
                            <td>${saleOrder.vendor_name}</td>
                            <td>${saleOrder.product_price}</td>
                            <td>${saleOrder.quantity}</td>
                            <td>${saleOrder.amount}</td>
                            <td>${saleOrder.addon_amount}</td>
                            <td>${saleOrder.material_name}</td>
                            <td>${saleOrder.material_amount}</td>
                            <td>${saleOrder.commission_percentage}</td>
                            <td>${saleOrder.total_amount}</td>
                            <td>${orderStatusText}</td>
                <td>
    <button class="btn btn-sm 
        ${orderStatusText === '3' || orderStatusText.toLowerCase() === 'shipped' ? 'btn-success' : 
        (orderStatusText === '5' || orderStatusText.toLowerCase() === 'delivered' ? 'btn-success' : 
        (orderStatusText === '0' || orderStatusText.toLowerCase() === 'pending' ? 'btn-secondary' :
        (orderStatusText === '1' || orderStatusText.toLowerCase() === 'confirmed' ? 'btn-secondary' :
        (orderStatusText === '2' || orderStatusText.toLowerCase() === 'packed' ? 'btn-secondary' :
        (orderStatusText === '4' || orderStatusText.toLowerCase() === 'cancelled' ? 'btn-secondary' : '')))))} 
        receive-order-btn" 
        data-index="${index}" 
        data-status="${orderStatusText}" 
        data-seller-id="${saleOrder.seller_id}"  
        ${(orderStatusText === '5' || orderStatusText.toLowerCase() === 'delivered') ? 'disabled' : ''}>

        ${orderStatusText === '3' || orderStatusText.toLowerCase() === 'shipped' ? 'Order Receive' : 
        (orderStatusText === '5' || orderStatusText.toLowerCase() === 'delivered' ? 'Order Received' : 'Waiting for receive')}
    </button>
</td>

                            <td><img src="http://3.7.112.78/bespoke/public/${saleOrder.product_image}" alt="Product Image" width="50"></td>
                            <td><button class="btn btn-sm btn-primary view-addons" data-index="${index}">View Addons</button></td>
                        </tr>`;
                        });
                        $('#saleOrdersTableBody').html(saleOrdersHTML);

                        // Save sale orders globally to access them in the addon modal
                        window.saleOrdersData = saleOrders;

                        // Show Order Details Modal
                        var orderDetailsModal = new bootstrap.Modal(document.getElementById(
                            'orderDetailsModal'));
                        orderDetailsModal.show();
                    } else {
                        alert('No details found for this order.');
                    }
                },
                error: function(xhr, status, error) {
                    console.log('Error:', error);
                    alert('An error occurred while fetching the order details.');
                }
            });
        });

        // Handle "View Addons" Button Click
        $(document).on('click', '.view-addons', function() {
            let saleOrderIndex = $(this).data('index');
            let saleOrder = window.saleOrdersData[saleOrderIndex];

            // Apply inline blur effect to the first modal
            $('#orderDetailsModal .modal-content').css({
                'filter': 'blur(5px)',
                'transition': 'filter 0.3s ease'
            });

            $('#addonProductName').text(saleOrder.product_name);

            let addonsHTML = '';
            saleOrder.addons.forEach(function(addon) {
                addonsHTML += `
        <tr>
            <td>${addon.addon_name}</td>
            <td>${addon.addon_price}</td>
            <td><img src="http://3.7.112.78/bespoke/public/${addon.addon_image}" alt="Addon Image" width="50"></td>
        </tr>`;
            });

            $('#addonDetailsTableBody').html(addonsHTML);

            // Show Addons Modal
            var addonsModal = new bootstrap.Modal(document.getElementById('addonsModal'));
            addonsModal.show();
        });

        $(document).on('hidden.bs.modal', '#addonsModal', function() {
            // Remove the blur effect when Addons Modal is closed
            $('#orderDetailsModal .modal-content').css({
                'filter': 'none',
                'transition': 'filter 0.3s ease'
            });
        });


        $("#OrdersTable").dataTable();

    });
</script>
<script>
    $(document).on('click', '#closeOrderDetailsModal', function() {
        $('#orderDetailsModal').modal('hide'); // Close Order Details Modal
    });

    $(document).on('click', '#closeAddonsModal', function() {
        $('#addonsModal').modal('hide'); // Close Addons Modal
    });

    $(document).ready(function() {

        $("#OrdersTable").dataTable(); // Initializes DataTables on the OrdersTable
    });
</script>
<script>
    document.addEventListener('click', function(event) {
        if (event.target && event.target.classList.contains('receive-order-btn') && !event.target.disabled) {
            const orderStatus = event.target.getAttribute('data-status');
            const sellerId = event.target.getAttribute('data-seller-id');

            if (orderStatus === '3' || orderStatus.toLowerCase() === 'shipped') {
                Swal.fire({
                    title: 'Confirm Order Receipt',
                    text: `Are you sure you want to mark this order as received?\n\nSeller ID: ${sellerId}`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, Received!',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
                        if (csrfTokenMeta) {
                            const csrfToken = csrfTokenMeta.getAttribute('content');

                            fetch('/bespoke/public/update-order-status', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': csrfToken
                                    },
                                    body: JSON.stringify({
                                        seller_id: sellerId,
                                        order_status: '5'
                                    })
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        event.target.textContent = 'Order Received';
                                        event.target.classList.remove('btn-success');
                                        event.target.classList.add('btn-success'); // Keep it green
                                        event.target.disabled = false; // Keep it enabled
                                        event.target.setAttribute('data-status', '5');

                                        Swal.fire({
                                            title: 'Success!',
                                            text: 'Order marked as received.',
                                            icon: 'success',
                                            timer: 1500,
                                            showConfirmButton: false
                                        });
                                    } else {
                                        Swal.fire('Error', 'Failed to update order status.',
                                            'error');
                                    }
                                })
                                .catch(() => {
                                    Swal.fire('Error', 'An error occurred while processing.',
                                        'error');
                                });
                        } else {
                            Swal.fire('Error', 'CSRF token not found. Please reload the page.',
                                'error');
                        }
                    }
                });
            }

        }

    });
</script>
<script>
    // Order Status Mapping
    let statusLabels = {
        "0": "Pending",
        "1": "Packed",
        "2": "Shipped",
        "3": "Delivered",
        "4": "Cancelled"
    };

    // Example Order Data
    let order = {
        order_status: "1", // Default status: Packed
        order_id: "" // Will be dynamically set
    };

    // Fetch CSRF token from meta tag
    let csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Display current status in modal
    $('#modalOrderStatus').text(statusLabels[order.order_status] || "Unknown");

    // Event listener for 'Change Status' button
    $('#changeStatusBtn').on('click', function() {
        // Get the order_id from the select element's data attribute
        order.order_id = $('#statusDropdown').data('order-id');

        console.log('Selected Order ID:', order.order_id); // Debugging

        // Toggle the status dropdown
        $('#statusDropdown').toggle();
    });

    // Update Status with SweetAlert Confirmation when the status changes
    $('#statusDropdown').on('change', function() {
        let newStatus = $(this).val();

        Swal.fire({
            title: 'Are you sure?',
            text: `Change status to "${statusLabels[newStatus]}" for Order ID: ${order.order_id}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, change it!'
        }).then((result) => {
            if (result.isConfirmed) {
                // Send AJAX request to OrderController
                $.ajax({
                    url: '/bespoke/public/update-order-status-order-table', // Replace with your actual endpoint
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken // Include CSRF token here
                    },
                    data: {
                        order_id: order.order_id,
                        order_status: newStatus
                    },
                    success: function(response) {
                        if (response.success) {
                            // Update the status in the modal
                            order.order_status = newStatus;
                            $('#modalOrderStatus').text(statusLabels[newStatus]);

                            Swal.fire('Updated!',
                                `The order status has been changed for Order ID: ${order.order_id}.`,
                                'success');
                        } else {
                            Swal.fire('Error!', response.message ||
                                'Failed to update the order status.', 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Error!',
                            'Something went wrong while updating the status.', 'error');
                    }
                });
            }
            $('#statusDropdown').hide(); // Hide dropdown after confirmation
        });
    });
</script>
