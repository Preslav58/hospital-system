<?php
require 'config.php';
$msg = '';

// Добавянe
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_doctor'])) {
    $name = $_POST['name'];
    $specialty = $_POST['specialty'];
    $phone =  $_POST['phone'];
    
    $stmt = $pdo->prepare("INSERT INTO doctors (name, specialty, phone) VALUES (?, ?, ?)");
    $stmt->execute([$name, $specialty, $phone]);
    $msg = "<p class='success'>Лекарят е добавен успешно!</p>";
}

// Редактиране
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_doctor'])) {
    $name = $_POST['name'];
    $specialty = $_POST['specialty'];
    $phone =  $_POST['phone'];
    $doctor_id = $_POST['doctor_id'];
    
    $stmt = $pdo->prepare("UPDATE doctors SET name = ?, specialty = ?, phone = ? WHERE id = ?");
    $stmt->execute([$name, $specialty, $phone, $doctor_id]);
    
    // Презареждаме страницата, за да се обнови списъкът
    header("Location: doctors.php?success=1");
    exit;
}

if (isset($_GET['success'])) {
    $msg = "<p class='success'>Данните на лекаря са обновени успешно!</p>";
}

// Изтриване
if (isset($_GET['del'])) {
    $stmt = $pdo->prepare("DELETE FROM doctors WHERE id = ?");
    $stmt->execute([$_GET['del']]);
    
    // Презареждаме страницата, за да се обнови списъкът
    header("Location: doctors.php"); //изчистваме URL адреса от параметъра ?edit
    exit;
}

// ИЗВЛИЧАНЕ НА ДАННИ ЗА ПОПЪЛВАНЕ ВЪВ ФОРМАТА (АКО Е НАТИСНАТ БУТОН "РЕДАКТИРАЙ")
$edit_mode = false; // По подразбиране не сме в режим на редакция
$doc = ['id' => '', 'name' => '', 'specialty' => '', 'phone' => '']; // Празни данни

if (isset($_GET['edit'])) {
    $edit_mode = true;
    $stmt = $pdo->prepare("SELECT * FROM doctors WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $doc = $stmt->fetch();
}

require 'header.php';
?>

<h2>Управление на Лекари</h2>

<?php
echo $msg; 
?>

<div class="card">
    <h3><?php 
    if($edit_mode) {
        echo "Редактиране на лекар"; 
    } else {
        echo "Добави нов лекар"; 
    }?></h3>
    
    <form method="POST">
         <!-- Скрито поле, което пази ID-то на лекаря -->
        <?php if($edit_mode): ?>
            <input type="hidden" name="doctor_id" value="<?php echo $doc['id']; ?>">
        <?php endif; ?>
            
        <div class="form-group">
            <label>Име на лекар:</label>
            <input type="text" name="name" value="<?php echo $doc['name']; ?>" required>
        </div>
        
        <div class="form-group">
            <label>Специалност (Само една):</label>
             <select name="specialty" required>
                <option value="">-- Избери специалност --</option>
                
                <option value="Хирург" <?php
                if($doc['specialty'] == 'Хирург'){echo 'selected';}
                ?>>Хирург</option>
                
                <option value="Кардиолог" <?php
                if($doc['specialty'] == 'Кардиолог') {echo 'selected';}
                ?>>Кардиолог</option>
                
                <option value="Педиатър" <?php
                if($doc['specialty'] == 'Педиатър') {echo 'selected';}
                ?>>Педиатър</option>
                
                <option value="Невролог" <?php 
                if($doc['specialty'] == 'Невролог') {echo 'selected';}
                ?>>Невролог</option>
                
                <option value="Ортопед" <?php
                if($doc['specialty'] == 'Ортопед') {echo 'selected';}
                ?>>Ортопед</option>
                
                <option value="Обща медицина" <?php
                if($doc['specialty'] == 'Обща медицина') {echo 'selected';}
                ?>>Обща медицина</option>
             </select>
        </div>
        
        <div class="form-group">
            <label>Телефон:</label>
            <input type="text" name="phone" value="<?php echo $doc['phone']; ?>" required>
        </div>
        
        <!-- Сменяме бутона в зависимост от режима -->
        <div class="button-group">
            <?php if($edit_mode): ?>
                <button type="submit" name="update_doctor" class="btn">Запази промените</button>
                <a href="doctors.php" class="btn btn-danger">Отказ</a>
            <?php else: ?>
                <button type="submit" name="save_doctor" class="btn">Добави лекар</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<h3>Списък с лекари</h3>
<table>
    <tr>
        <th>Име</th>
        <th>Специалност</th>
        <th>Телефон</th>
        <th>Действие</th>
    </tr>
    
    <?php
    $stmt = $pdo->query("SELECT * FROM doctors ORDER BY id DESC");
    while ($row = $stmt->fetch()) {
        echo "<tr>
                <td>{$row['name']}</td>
                <td>{$row['specialty']}</td>
                <td>{$row['phone']}</td>
                    
                <td><!-- БУТОН ЗА РЕДАКТИРАНЕ -->
                    <a href='?edit={$row['id']}' class='btn btn-warning'>Редактирай</a>
                       
                    <!-- БУТОН ЗА ИЗТРИВАНЕ -->
                    <a href='?del={$row['id']}' class='btn btn-danger'
                    onclick='return confirm(\"Сигурни ли сте?\")'>Изтрий</a></td>
              </tr>";
    }
    ?>
</table>

<?php 
require 'footer.php'; 
?>