<style>
.clock-section{
    background:#050816 !important;
    padding:5px 0 !important;
}

.clock-box{
    border:1px solid #38bdf8 !important;
    border-radius:12px !important;
    padding:8px 16px !important;
    display:flex !important;
    justify-content:space-between !important;
    align-items:center !important;
    background:linear-gradient(135deg,#050816,#111827) !important;
    box-shadow:0 0 12px rgba(56,189,248,.5) !important;
}

.clock-left,
.clock-right{
    display:flex !important;
    align-items:center !important;
    gap:10px !important;
}

.date-icon,
.clock-icon{
    width:36px !important;
    height:36px !important;
    border-radius:50% !important;
    display:flex !important;
    align-items:center !important;
    justify-content:center !important;
    font-size:16px !important;
    color:#38bdf8 !important;
    border:1px solid #38bdf8 !important;
    box-shadow:0 0 10px #38bdf8 !important;
}

.clock-left h3{
    color:#fff !important;
    font-size:15px !important;
    margin:0 !important;
    line-height:1.2 !important;
}

.clock-left p{
    color:#93c5fd !important;
    margin:0 !important;
    font-size:12px !important;
}

.clock-right h1{
    color:#facc15 !important;
    font-size:24px !important;
    font-weight:700 !important;
    margin:0 !important;
    line-height:1.1 !important;
    text-shadow:0 0 10px #facc15 !important;
}

.clock-right span{
    color:#38bdf8 !important;
    font-size:13px !important;
    font-weight:700 !important;
}

@media(max-width:768px){
    .clock-box{
        flex-direction:column !important;
        gap:8px !important;
        text-align:center !important;
    }

    .clock-left,
    .clock-right{
        justify-content:center !important;
    }

    .clock-right h1{
        font-size:20px !important;
    }
}
</style>

<div class="clock-section">
    <div class="container">
        <div class="clock-box">

            <div class="clock-left">
                <div class="date-icon">
                    <i class="bi bi-calendar3"></i>
                </div>

                <div>
                    <h3 id="currentDate">Loading date...</h3>
                    <p>Stay Updated, Stay Ahead</p>
                </div>
            </div>

            <div class="clock-right">
                <div class="clock-icon">
                    <i class="bi bi-clock"></i>
                </div>

                <div>
                    <h1 id="digitalClock">00:00:00</h1>
                    <span>IST</span>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function updateClock() {
    const now = new Date();

    document.getElementById("currentDate").innerHTML =
        now.toLocaleDateString("en-IN", {
            weekday: "long",
            day: "2-digit",
            month: "long",
            year: "numeric"
        });

    document.getElementById("digitalClock").innerHTML =
        now.toLocaleTimeString("en-IN", {
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit",
            hour12: true
        });
}

updateClock();
setInterval(updateClock, 1000);
</script>