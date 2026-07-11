<footer class="bg-dark text-white pt-5 pb-3 mt-5">

    <div class="container">

        <div class="row">

            <div class="col-md-4">
                <h4>NaukriNotice</h4>
                <p>
                    India's trusted portal for Government Jobs,
                    Results, Admit Cards, Answer Keys and Exam Updates.
                </p>
            </div>

            <div class="col-md-2">
                <h5>Quick Links</h5>

                <ul class="list-unstyled">
                    <li><a href="index.php" class="text-white text-decoration-none">Home</a></li>
                    <li><a href="jobs.php" class="text-white text-decoration-none">Latest Jobs</a></li>
                    <li><a href="results.php" class="text-white text-decoration-none">Results</a></li>
                    <li><a href="admit-card.php" class="text-white text-decoration-none">Admit Card</a></li>
                    <li><a href="contact.php" class="text-white text-decoration-none">Contact Us</a></li>
                </ul>
                
            </div>

            <div class="col-md-3">
                <h5>Categories</h5>

                <ul class="list-unstyled">
                    <li>SSC Jobs</li>
                    <li>Railway Jobs</li>
                    <li>Bank Jobs</li>
                    <li>UPSC Jobs</li>
                </ul>
            </div>

            <div class="col-md-3">
                <h5>Contact</h5>

                <p>Email:<br>support@naukrinotice.com</p>

                <p>Phone:<br>+91 9876543210</p>
            </div>

        </div>

        <hr>
        <div class="text-center my-3">
    <strong>Total Visitors:</strong> <?php echo $totalVisitors ?? 0; ?> |
    <strong>Today:</strong> <?php echo $todayVisitors ?? 0; ?>
</div>

        <div class="text-center">

            © <?php echo date("Y"); ?>

            NaukriNotice.com

            All Rights Reserved.

        </div>

    </div>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    document.querySelectorAll(".box-link").forEach(function(link){

        let id = link.getAttribute("data-link-id");

        if(sessionStorage.getItem("clicked_" + id)){
            link.classList.add("clicked-link");
        }

        link.addEventListener("click", function(){
            sessionStorage.setItem("clicked_" + id, "yes");
            link.classList.add("clicked-link");
        });

    });

});
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    document.querySelectorAll(".box-link").forEach(function(link){

        let id = link.getAttribute("data-link-id");

        if(sessionStorage.getItem("clicked_" + id)){
            link.classList.add("clicked-link");
        }

        link.addEventListener("click", function(){
            sessionStorage.setItem("clicked_" + id, "yes");
            link.classList.add("clicked-link");
        });

    });

});
</script>
</body>
</html>