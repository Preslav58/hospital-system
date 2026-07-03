<?php
require 'config.php';
$msg = '';

// Добавяне
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_patient'])) {
    $name = $_POST['name'];
    $egn = $_POST['egn'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO patients (name, egn) VALUES (?, ?)");
        $stmt->execute([$name, $egn]);
        $msg = "<p class='success'>Пациентът е добавен успешно!</p>";
    } catch (Exception $e) {
        $msg = "<p class='error'>Грешка! Възможно е ЕГН вече да съществува.</p>";
    }
}

// Редактиране
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_patient'])) {
    $id = $_POST['patient_id'];
    $name = $_POST['name'];
    $egn = $_POST['egn'];
    
    try {
        $stmt = $pdo->prepare("UPDATE patients SET name = ?, egn = ? WHERE id = ?");
        $stmt->execute([$name, $egn, $id]);
        
        // Презареждаме страницата, за да се обнови списъкът
        header("Location: patients.php?success=1");
        exit;
    } catch (Exception $e) {
        $msg = "<p class='error'>Грешка при редакция! Това ЕГН вече се използва от друг пациент.</p>";
    }
}

if (isset($_GET['success'])) {
    $msg = "<p class='success'>Данните на пациентът са обновени успешно!</p>";
}

// Изтриване
if (isset($_GET['del'])) {
    $stmt = $pdo->prepare("DELETE FROM patients WHERE id = ?");
    $stmt->execute([$_GET['del']]);
    
    // Презареждаме страницата, за да се обнови списъкът
    header("Location: patients.php");
    exit;  //Спираме изпълнението на останалия код на страницата
}

// ИЗВЛИЧАНЕ НА ДАННИ ЗА ПОПЪЛВАНЕ ВЪВ ФОРМАТА (АКО Е НАТИСНАТ БУТОН "РЕДАКТИРАЙ")
$edit_mode = false; 
$pat = ['id' => '', 'name' => '', 'egn' => ''];

if (isset($_GET['edit'])) {
    $edit_mode = true;
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $pat = $stmt->fetch();
}

require 'header.php';
?>

<h2>Управление на Пациенти</h2>

<?php
echo $msg; 
?>

<div class="card">
     <h3><?php
     if($edit_mode) {
         echo "Редактиране на пациент";
     } else { 
         echo "Добави нов пациент"; 
     } ?></h3>
    
    <form method="POST">
        
         <!-- Скрито поле, което пази ID-то на пациента -->
         <?php if($edit_mode): ?>
            <input type="hidden" name="patient_id" value="<?php echo $pat['id']; ?>">
        <?php endif; ?>
            
        <div class="form-group">
            <label>Име на пациент:</label>
            <input type="text" name="name" value="<?php echo $pat['name']; ?>" required>
        </div>
        
        <div class="form-group">
            <label>ЕГН:</label>
            <input type="text" name="egn" maxlength="10" value="<?php echo $pat['egn']; ?>" required>
        </div>
        
        <div class="button-group">
            <?php if($edit_mode): ?>
                <button type="submit" name="update_patient" class="btn">Запази промените</button>
                <a href="patients.php" class="btn btn-danger">Отказ</a>
            <?php else: ?>
                <button type="submit" name="save_patient" class="btn">Запази</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<h3>Списък с пациенти</h3>
<table>
    <tr>
        <th>ID</th
        ><th>Име</th>
        <th>ЕГН</th>
        <th>Действие</th>
    </tr>
    
    <?php
    $stmt = $pdo->query("SELECT * FROM patients ORDER BY id DESC");
    while ($row = $stmt->fetch()) {
        echo "<tr>
                <td>{$row['id']}</td> 
                <td>{$row['name']}</td>
                <td>{$row['egn']}</td>
                <td> <!-- БУТОН ЗА РЕДАКТИРАНЕ -->
                    <a href='?edit={$row['id']}' class='btn btn-warning'>Редактирай</a>
                        
                     <!-- БУТОН ЗА ИЗТРИВАНЕ -->
                    <a href='?del={$row['id']}' class='btn btn-danger' 
                    onclick='return confirm(\"Сигурни ли сте?\")'>Изтрий</a></td>
              </tr>";
        // href='?del={$row['id']}' -> създава линк към същата страница + ID-то на пациента
    }
    ?>
</table>

<?php
require 'footer.php'; 
?>

