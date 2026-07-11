<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NaukriNotice Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
	<link rel="stylesheet" href="../../assets/css/style.css">

    <style>
        body{
            background:#f4f6f9;
        }

        .sidebar{
            width:250px;
            min-height:100vh;
            background:#0d6efd;
        }

        .sidebar a{
            color:#fff;
            display:block;
            padding:12px 20px;
            text-decoration:none;
        }

        .sidebar a:hover{
            background:rgba(255,255,255,.15);
        }

        .content{
            flex:1;
            padding:25px;
        }

        .stat-card{
            border:none;
            border-radius:12px;
        }
		.form-section{
    border:1px solid #ddd !important;
    border-radius:8px !important;
    overflow:hidden !important;
    margin-bottom:25px !important;
    background:#ffffff !important;
    box-shadow:0 2px 8px rgba(0,0,0,0.06) !important;
}

.form-section-title{
    padding:12px 18px !important;
    font-size:20px !important;
    font-weight:700 !important;
    display:block !important;
}

.form-section-body{
    padding:20px !important;
}

.form-section-title.basic{
    background:#0d6efd !important;
    color:#ffffff !important;
}

.form-section-title.date{
    background:#198754 !important;
    color:#ffffff !important;
}

.form-section-title.vacancy{
    background:#6c757d !important;
    color:#ffffff !important;
}

.form-section-title.admit{
    background:#ffc107 !important;
    color:#000000 !important;
}

.form-section-title.syllabus{
    background:#0dcaf0 !important;
    color:#000000 !important;
}

.form-section-title.links{
    background:#dc3545 !important;
    color:#ffffff !important;
}

.form-section-title.content-box{
    background:#6f42c1 !important;
    color:#ffffff !important;
}

.form-section-title.custom{
    background:#343a40 !important;
    color:#ffffff !important;
}

.form-action-box{
    background:#ffffff !important;
    border:1px solid #ddd !important;
    border-radius:8px !important;
    padding:20px !important;
    margin-bottom:30px !important;
}
.form-section-title.answerkey{
    background:#fd7e14 !important;
    color:#ffffff !important;
}
.form-section-title.resultmodule{
    background:#20c997 !important;
    color:#ffffff !important;
}
    </style>

</head>
<body>

<div class="d-flex">