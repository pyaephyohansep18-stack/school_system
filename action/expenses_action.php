<?php
session_start();
include '../core/db.php';

// 1. Add Expense Category
if (isset($_POST['add_category'])) {
    $name = $_POST['name'];
    $conn->query("INSERT INTO expense_categories (name) VALUES ('$name')");
    $_SESSION['success'] = "New Category Added!";
    header("Location: ../expenses.php"); exit();
}

// 2. Add Expense Record
if (isset($_POST['add_expense'])) {
    $category_id = $_POST['category_id'];
    $amount = $_POST['amount'];
    $description = $_POST['description'];
    $date = $_POST['expense_date'];
    $added_by = $_SESSION['user_id'];

    $stmt = $conn->prepare("INSERT INTO expenses (category_id, amount, description, expense_date, added_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isssi", $category_id, $amount, $description, $date, $added_by);
    
    if($stmt->execute()){
        $_SESSION['success'] = "Expense Recorded Successfully!";
    } else {
        $_SESSION['error'] = "Error adding expense.";
    }
    header("Location: ../expenses.php"); exit();
}

// 3. Delete Expense
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM expenses WHERE id = $id");
    $_SESSION['success'] = "Record Deleted!";
    header("Location: ../expenses.php"); exit();
}
?>