<?php
session_start();
include '../core/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit(); }

// --- 1. ADD PHYSICAL BOOK ---
if (isset($_POST['add_book'])) {
    $title = $_POST['title'];
    $author = $_POST['author'];
    $category = $_POST['category'];
    $isbn = $_POST['isbn'];
    $shelf = $_POST['shelf_no'];

    $stmt = $conn->prepare("INSERT INTO books (title, author, category, isbn, shelf_no) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $title, $author, $category, $isbn, $shelf);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "New Book Added to Library!";
    } else {
        $_SESSION['error'] = "Error adding book.";
    }
    header("Location: ../library.php"); exit();
}

// --- 2. UPLOAD E-BOOK (NEW) ---
if (isset($_POST['upload_ebook'])) {
    $title = $_POST['title'];
    $author = $_POST['author'];
    $category = $_POST['category'];
    $uid = $_SESSION['user_id'];

    // Folder မရှိရင် ဆောက်မည်
    $target_dir = "../assets/uploads/ebooks/";
    if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }

    // File Name ပြင်ဆင်မည်
    $ext = pathinfo($_FILES['ebook_file']['name'], PATHINFO_EXTENSION);
    $new_name = "EBOOK_" . time() . "." . $ext;
    $target_file = $target_dir . $new_name;
    $db_path = "assets/uploads/ebooks/" . $new_name;

    // PDF ဟုတ်မဟုတ် စစ်ဆေးမည်
    if (strtolower($ext) != 'pdf') {
        $_SESSION['error'] = "Only PDF files are allowed!";
        header("Location: ../library.php"); exit();
    }

    if (move_uploaded_file($_FILES['ebook_file']['tmp_name'], $target_file)) {
        $stmt = $conn->prepare("INSERT INTO ebooks (title, author, category, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $title, $author, $category, $db_path, $uid);

        if ($stmt->execute()) {
            $_SESSION['success'] = "E-Book Uploaded Successfully!";
        } else {
            $_SESSION['error'] = "Database Error: " . $conn->error;
        }
    } else {
        $_SESSION['error'] = "File upload failed.";
    }
    header("Location: ../library.php"); exit();
}

// --- 3. ISSUE BOOK ---
if (isset($_POST['issue_book'])) {
    $book_id = $_POST['book_id'];
    $student_id = $_POST['student_id'];
    $issue_date = date('Y-m-d');
    $due_date = $_POST['return_due_date'];

    $check = $conn->query("SELECT status FROM books WHERE id = $book_id");
    $book = $check->fetch_assoc();

    if ($book['status'] == 'available') {
        $stmt = $conn->prepare("INSERT INTO book_issues (book_id, student_id, issue_date, return_due_date) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $book_id, $student_id, $issue_date, $due_date);
        
        if ($stmt->execute()) {
            $conn->query("UPDATE books SET status = 'issued' WHERE id = $book_id");
            $_SESSION['success'] = "Book Issued Successfully!";
        } else {
            $_SESSION['error'] = "Error issuing book.";
        }
    } else {
        $_SESSION['error'] = "Book is already issued!";
    }
    header("Location: ../library.php"); exit();
}

// --- 4. RETURN BOOK ---
if (isset($_GET['return_id'])) {
    $issue_id = $_GET['return_id'];
    $today = date('Y-m-d');

    $sql = "SELECT * FROM book_issues WHERE id = $issue_id";
    $res = $conn->query($sql);
    $issue = $res->fetch_assoc();

    $fine = 0;
    if ($today > $issue['return_due_date']) {
        $diff = strtotime($today) - strtotime($issue['return_due_date']);
        $days_late = floor($diff / (60 * 60 * 24));
        $fine = $days_late * 100; // တစ်ရက် ၁၀၀ ကျပ် ဒဏ်ကြေး (ဥပမာ)
    }

    $stmt = $conn->prepare("UPDATE book_issues SET return_date_actual = ?, status = 'returned', fine_amount = ? WHERE id = ?");
    $stmt->bind_param("sdi", $today, $fine, $issue_id);
    
    if ($stmt->execute()) {
        $conn->query("UPDATE books SET status = 'available' WHERE id = " . $issue['book_id']);
        $msg = "Book Returned!";
        if($fine > 0) $msg .= " Late Fine: " . $fine . " Ks";
        $_SESSION['success'] = $msg;
    } else {
        $_SESSION['error'] = "Error returning book.";
    }
    header("Location: ../library.php"); exit();
}

// --- 5. DELETE PHYSICAL BOOK ---
if (isset($_GET['delete_book'])) {
    $id = $_GET['delete_book'];
    $conn->query("DELETE FROM books WHERE id = $id");
    $_SESSION['success'] = "Physical Book Deleted!";
    header("Location: ../library.php"); exit();
}

// --- 6. DELETE E-BOOK (Optional) ---
if (isset($_GET['delete_ebook'])) {
    $id = $_GET['delete_ebook'];
    
    // ဖိုင်ကိုပါ ဖျက်ချင်ရင်
    $res = $conn->query("SELECT file_path FROM ebooks WHERE id = $id");
    if($row = $res->fetch_assoc()) {
        if(file_exists("../" . $row['file_path'])) {
            unlink("../" . $row['file_path']);
        }
    }

    $conn->query("DELETE FROM ebooks WHERE id = $id");
    $_SESSION['success'] = "E-Book Deleted!";
    header("Location: ../library.php"); exit();
}
?>