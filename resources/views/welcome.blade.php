<!DOCTYPE html>
<html>
<head>
    <title>Hotel Search</title>

    <style>
        body {
            font-family: Arial;
            background: linear-gradient(to right, #eef2f3, #dfe9f3);
            padding: 30px;
        }

        h2 {
            text-align: center;
        }

        .search-box {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-bottom: 30px;
            background: #fff;
            padding: 15px;
            border-radius: 10px;
        }

        input, button {
            padding: 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }

        button {
            background: #0d1b2a;
            color: #fff;
            cursor: pointer;
        }

        .card {
            background: #fff;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
        }

        .available { color: green; font-weight: bold; }
        .sold { color: red; font-weight: bold; }

        .plan {
            margin-top: 10px;
            padding: 10px;
            background: #f1f1f1;
            border-radius: 6px;
        }

        .price {
            font-weight: bold;
            color: #0d1b2a;
        }

        /* Toast */
        #toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #ff4d4d;
            color: #fff;
            padding: 12px 20px;
            border-radius: 6px;
            display: none;
        }
    </style>
</head>
<body>

<h2>Hotel Booking Search</h2>

<div class="search-box">
    <input type="date" id="check_in">
    <input type="date" id="check_out">
    <input type="number" id="guests" placeholder="Guests">
    <button onclick="search()">Search</button>
</div>

<div id="toast"></div>
<div id="results"></div>

<script>
    let today = new Date();
    let tomorrow = new Date();
    tomorrow.setDate(today.getDate() + 1);

    function formatDate(date) {
        return date.toISOString().split('T')[0];
    }

    let checkIn = document.getElementById('check_in');
    let checkOut = document.getElementById('check_out');
    let guestInput = document.getElementById('guests');

    // Default values
    checkIn.value = formatDate(today);
    checkOut.value = formatDate(tomorrow);
    guestInput.value = 1;

    // Disable past dates
    checkIn.min = formatDate(today);
    checkOut.min = formatDate(tomorrow);

    // Fix checkout logic
    checkIn.addEventListener('change', function () {
        let d = new Date(this.value);
        d.setDate(d.getDate() + 1);
        checkOut.min = formatDate(d);

        if (new Date(checkOut.value) <= new Date(this.value)) {
            checkOut.value = formatDate(d);
        }
    });

    function showToast(msg) {
        let toast = document.getElementById("toast");
        toast.innerText = msg;
        toast.style.display = "block";

        setTimeout(() => {
            toast.style.display = "none";
        }, 3000);
    }

    function search() {
        let check_in = checkIn.value;
        let check_out = checkOut.value;
        let guests = guestInput.value;

        // validation
        if (!guests || guests <= 0) {
            showToast("Please enter valid guest number");
            return;
        }

        document.getElementById('results').innerHTML = "Loading...";

        fetch(`/api/search?check_in=${check_in}&check_out=${check_out}&guests=${guests}`)
        .then(res => res.json())
        .then(res => {
            if (!res.status) {

                // main message
                if (res.message) {
                    showToast(res.message);
                }

                // specific field error (guests)
                if (res.errors && res.errors.guests) {
                    showToast(res.errors.guests[0]);
                }

                document.getElementById('results').innerHTML = "";
                return;
            }

            let rooms = res.data;
            let html = "";

            if (!rooms || rooms.length === 0) {
                html = "<p>No rooms found</p>";
            }

            rooms.forEach(room => {

                html += `<div class="card">
                    <h3>${room.room_type}</h3>
                    <p>Max Adults: ${room.max_adults}</p>
                    <p>Status: 
                        <span class="${room.available ? 'available' : 'sold'}">
                            ${room.available ? 'Available' : 'Sold Out'}
                        </span>
                    </p>
                `;

                room.rate_plans.forEach(plan => {

                    html += `
                        <div class="plan">
                            <p><b>${plan.rate_plan_name}</b> (${plan.rate_plan_code})</p>
                            <p>Price/Night: ₹${plan.price_per_night}</p>
                            <p>Nights: ${plan.nights}</p>
                            <p>Total: ₹${plan.total_base_price}</p>
                            <p>Discount: ${plan.discount_percent}%</p>
                            <p>Discount Amount: ₹${plan.discount_amount}</p>
                            <p class="price">Final Price: ₹${plan.final_price}</p>
                            <p>Available Rooms: ${plan.available_rooms}</p>
                        </div>
                    `;
                });

                html += `</div>`;
            });

            document.getElementById('results').innerHTML = html;

        })
        .catch(() => {
            document.getElementById('results').innerHTML = "Error loading data";
        });
    }
</script>

</body>
</html>