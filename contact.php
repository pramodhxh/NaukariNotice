<?php
include 'includes/header.php';
include 'includes/topbar.php';
include 'includes/navbar.php';
?>

<div class="container my-5">

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="card shadow border-0">

                <div class="card-body">

                    <h2 class="mb-4 text-center">
                        Contact Us
                    </h2>

                    <div class="row">

                        <div class="col-md-6 mb-4">
                            <h5>Office Address</h5>

                            <p>
                                NaukriNotice Team<br>
                                Noida, Uttar Pradesh<br>
                                India
                            </p>
                        </div>

                        <div class="col-md-6 mb-4">
                            <h5>Contact Information</h5>

                            <p>
                                Email: info@naukrinotice.com<br>
                                Phone: +91-XXXXXXXXXX
                            </p>
                        </div>

                    </div>

                    <hr>

                    <form>

                        <div class="mb-3">
                            <label>Name</label>
                            <input type="text"
                                   class="form-control">
                        </div>

                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email"
                                   class="form-control">
                        </div>

                        <div class="mb-3">
                            <label>Message</label>
                            <textarea class="form-control"
                                      rows="5"></textarea>
                        </div>

                        <button class="btn btn-primary">
                            Send Message
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<?php include 'includes/footer.php'; ?>