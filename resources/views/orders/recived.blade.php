@include('layout.header')

<div class="container mt-5">

    <h1 style="margin-top: 10px; font-size: 24px;">Order Details</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Report</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Order Details</a></li>
        </ul>
    </nav>


    <div class="card">
        <div class="card-body">
            <label for="order_id" class="form-label">Enter Order ID</label>
            <input type="text" id="order_id" class="form-control" placeholder="Enter Order ID">
            <button class="btn btn-primary mt-3 w-100" id="fetchOrder">Get Order</button>
        </div>
    </div>

    <div id="orderDetails" class="mt-4 d-none">
        <div class="card p-4 shadow-sm">
            <h4 class="text-center mb-4">Order Information</h4>
            <table class="table table-bordered">
                <tbody>
                    <tr>
                        <th>Order ID</th>
                        <td id="orderId"></td>
                    </tr>
                    <tr>
                        <th>Username</th>
                        <td id="username"></td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td id="email"></td>
                    </tr>
                    <tr>
                        <th>Mobile</th>
                        <td id="mobile"></td>
                    </tr>
                    <tr>
                        <th>Order Date</th>
                        <td id="orderDate"></td>
                    </tr>
                    <tr>
                        <th>Total Amount</th>
                        <td id="totalAmount"></td>
                    </tr>
                </tbody>
            </table>
            <button class="btn btn-success w-100" id="downloadInvoice">Download Invoice</button>
        </div>
    </div>

</div>

@include('layout.footer')

<!-- Include Required JS Libraries -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<script>
    var orderData = null;

    $(document).ready(function() {
        $('#fetchOrder').click(function() {
            let orderId = $('#order_id').val();

            if (!orderId) {
                Swal.fire('Error', 'Please enter an Order ID', 'error');
                return;
            }

            $.ajax({
                url: '/bespoke/public/get-order-details',
                type: 'GET',
                data: {
                    order_id: orderId
                },
                success: function(response) {
                    orderData = response;
                    if (response.status === 'true') {
                        let order = response.order;
                        $('#orderId').text(order.order_id);
                        $('#username').text(order.user.username);
                        $('#email').text(order.user.email);
                        $('#mobile').text(order.user.mobile);
                        $('#orderDate').text(order.order_date);
                        $('#totalAmount').text(order.payable_price);

                        // Address details
                        if (order.address) {
                            $('#addressName').text(order.address.name);
                            $('#addressPhone').text(order.address.phone);
                            $('#addressPincode').text(order.address.pincode);
                            $('#addressState').text(order.address.state);
                            $('#addressCity').text(order.address.city);
                            $('#addressHouse').text(order.address.house_building_name);
                            $('#addressArea').text(order.address.area_colony);
                            $('#addressLandmark').text(order.address.landmark_nearby);
                        } else {
                            $('#addressSection').html("<p>No address found</p>");
                        }

                        $('#orderDetails').removeClass('d-none');
                    } else {
                        Swal.fire('Error', 'Order not found', 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Something went wrong', 'error');
                }
            });
        });

        $('#downloadInvoice').click(function() {
            if (!orderData) {
                Swal.fire('Error', 'No order data available', 'error');
                return;
            }

            const {
                jsPDF
            } = window.jspdf;
            const doc = new jsPDF();

            // Set the title (we want the title to be bold)
            doc.setFontSize(16);
            doc.setTextColor(0, 0, 102);
            doc.setFont("helvetica", "bold");
            doc.text("Invoice", 105, 20, null, null, "center");

            // Reset font for the rest (normal for content except headers)
            doc.setFont("helvetica", "normal");

            // Dummy "From" address (Store/Company Details)
            let fromAddress = {
                name: "XYZ Store",
                addressLine1: "123 Main Street",
                addressLine2: "Suite 456",
                city: "Some City",
                state: "Some State",
                pincode: "123456",
                phone: "+1 800 123 4567",
                email: "contact@xyzstore.com"
            };

            let address = orderData.order.address;
            let order = orderData.order;
            let user = order.user;

            let yPosition = 35;
            let leftX = 10;
            let rightX = 120;

            doc.setFontSize(12);
            doc.setTextColor(0, 0, 0);

            // --- "From" and "To" Section Headers (Bold Only) ---
            doc.setFont("helvetica", "bold");
            doc.text("From:", leftX, yPosition);
            doc.text("To:", rightX, yPosition);
            doc.setFont("helvetica", "normal"); // revert to normal

            // --- "From" Address (Normal Font) ---
            doc.text(fromAddress.name, leftX, yPosition + 7);
            doc.text(fromAddress.addressLine1, leftX, yPosition + 14);
            doc.text(fromAddress.addressLine2, leftX, yPosition + 21);
            doc.text(fromAddress.city + ", " + fromAddress.state + " - " + fromAddress.pincode, leftX, yPosition + 28);
            doc.text("Phone: " + fromAddress.phone, leftX, yPosition + 35);
            doc.text("Email: " + fromAddress.email, leftX, yPosition + 42);

            // --- "To" Address (Normal Font) ---
            doc.text(address.name, rightX, yPosition + 7);
            doc.text(address.phone, rightX, yPosition + 14);
            doc.text(address.house_building_name, rightX, yPosition + 35);
            doc.text(address.area_colony, rightX, yPosition + 42);
            doc.text(address.state + ", " + address.city, rightX, yPosition + 28);
            doc.text("Pincode: " + address.pincode, rightX, yPosition + 21);
            doc.text("Landmark: " + address.landmark_nearby, rightX, yPosition + 49);

            // --- Divider Line ---
            let lineY = yPosition + 55;
            doc.setLineWidth(0.5);
            doc.line(10, lineY, 200, lineY);

            // --- Order Details Section ---
            let detailsY = lineY + 10;
            // Header "Order Details" in bold
            doc.setFont("helvetica", "bold");
            doc.text("Order Details", leftX, detailsY);
            doc.setFont("helvetica", "normal"); // revert to normal

            doc.setLineWidth(0.2);
            doc.line(leftX, detailsY + 3, 200, detailsY + 3);
            detailsY += 10;
            doc.text("Order ID: " + order.order_id, leftX, detailsY);
            doc.text("Customer Name: " + user.username, leftX + 100, detailsY);
            detailsY += 6;
            doc.text("Email: " + user.email, leftX, detailsY);
            doc.text("Mobile: " + user.mobile, leftX + 100, detailsY);
            detailsY += 6;
            doc.text("Order Date: " + order.order_date, leftX, detailsY);

            detailsY += 10;

            // --- Product Details Header ---
            let productsY = detailsY + 40;
            // Set headers for product table in bold
            doc.setFont("helvetica", "bold");
            doc.text("Product Name", leftX, productsY);
            doc.text("Quantity", leftX + 100, productsY);
            doc.text("Price", leftX + 140, productsY);
            doc.setFont("helvetica", "normal"); // revert to normal
            productsY += 5;
            doc.setLineWidth(0.2);
            doc.line(leftX, productsY, 200, productsY); // Underline

            productsY += 8;
            order.sale_orders.forEach(saleOrder => {
                doc.text(saleOrder.product_name, leftX, productsY);
                doc.text(saleOrder.quantity.toString(), leftX + 110, productsY);
                doc.text("" + saleOrder.total_price, leftX + 140, productsY);
                productsY += 8;
            });

            // --- Total Price Calculation Summary ---
            productsY += 5;
            doc.line(leftX, productsY, 200, productsY); // Line above summary
            productsY += 8;
            // Set summary headers in bold
            doc.setFont("helvetica", "bold");
            doc.text("Total Product Price", leftX, productsY);
            doc.text("" + order.total_product_price, leftX + 140, productsY);
            productsY += 8;

            doc.text("Discount Applied", leftX, productsY);
            doc.text("-" + order.discount_amt, leftX + 140, productsY);
            productsY += 8;

            // Draw a line above "Final Payable Amount"
            doc.line(leftX, productsY, 200, productsY); // Line above "FINAL PAYABLE AMOUNT"
            productsY += 8; // Add some spacing between line and text

            // For final payable amount, you may use a larger font size if desired
            doc.setFontSize(14);
            doc.setTextColor(255, 0, 0);
            doc.text("Final Payable Amount", leftX, productsY);
            doc.text("" + order.payable_price, leftX + 140, productsY);
            // Revert font size and color for footer if needed
            doc.setFontSize(12);
            doc.setTextColor(0, 0, 0);
            doc.setFont("helvetica", "normal");

            // --- Footer Message (Bold) ---
            let footerY = productsY + 20;
            doc.setFont("helvetica", "bold");
            doc.setTextColor(0, 128, 0);
            doc.text("Thank you for your purchase!", 105, footerY, null, null, "center");

            // Save the document
            doc.save("invoice_" + order.order_id + ".pdf");
        });

    });
</script>