<?php
require 'config.php';
$msg = '';

// Добавяне
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_treatment'])) {
    $patient_id = $_POST['patient_id'];
    $doctor_id = $_POST['doctor_id'];
    $start_date = $_POST['treatment_date'];
    $duration = $_POST['duration'];
    $diagnosis = $_POST['diagnosis'];

    // ПРОВЕРКА Пациентът няма повече от едно лечение по едно и също време.
    // Изчисляваме дали има застъпване на датите.
    $check_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM treatments 
        WHERE patient_id = ? 
        AND treatment_date <= DATE_ADD(?, INTERVAL ? DAY) 
        AND DATE_ADD(treatment_date, INTERVAL duration DAY) >= ?
    ");
    
    $check_stmt->execute([$patient_id, $start_date, $duration, $start_date]);
    $overlaps = $check_stmt->fetchColumn();

    if ($overlaps > 0) {
        $msg = "<p class='error'>Грешка: Пациентът вече има регистрирано лечение, което се застъпва с този период!</p>";
    } else {
        $stmt = $pdo->prepare("INSERT INTO treatments (patient_id, doctor_id, treatment_date, duration, diagnosis) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$patient_id, $doctor_id, $start_date, $duration, $diagnosis]);
        $msg = "<p class='success'>Лечението е регистрирано успешно!</p>";
    }
}

// Редактиране
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_treatment'])) {
    $id = $_POST['treatment_id']; 
    $patient_id = $_POST['patient_id'];
    $doctor_id = $_POST['doctor_id'];
    $start_date = $_POST['treatment_date'];
    $duration = $_POST['duration'];
    $diagnosis = $_POST['diagnosis'];

    // ПРОВЕРКА Пациентът няма повече от едно лечение по едно и също време.
    // Изчисляваме дали има застъпване на датите.(ТУК добавяме "AND id != ?" за да игнорираме текущото лечение)
    $check_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM treatments 
        WHERE patient_id = ? 
        AND treatment_date <= DATE_ADD(?, INTERVAL ? DAY) 
        AND DATE_ADD(treatment_date, INTERVAL duration DAY) >= ?
        AND id != ? 
    ");
    
    $check_stmt->execute([$patient_id, $start_date, $duration, $start_date, $id]);
    $overlaps = $check_stmt->fetchColumn();

    if ($overlaps > 0) {
        $msg = "<p class='error'>Грешка: Променените дати се застъпват с друго съществуващо лечение на този пациент!</p>";
    } else {
        $stmt = $pdo->prepare("UPDATE treatments SET patient_id = ?, doctor_id = ?, treatment_date = ?, duration = ?, diagnosis = ? WHERE id = ?");
        $stmt->execute([$patient_id, $doctor_id, $start_date, $duration, $diagnosis, $id]);
        
        // Презареждаме страницата, за да се обнови списъкът
        header("Location: treatments.php?success=1");
        exit;
    }
}

if (isset($_GET['success'])) {
    $msg = "<p class='success'>Данните за лечението са обновени успешно!</p>";
}


// Изтриване
if (isset($_GET['del'])) {
    $stmt = $pdo->prepare("DELETE FROM treatments WHERE id = ?");
    $stmt->execute([$_GET['del']]);
    
    // Презареждаме страницата, за да се обнови списъкът
    header("Location: treatments.php");
    exit;
}

// ИЗВЛИЧАНЕ НА ДАННИ ЗА ПОПЪЛВАНЕ ВЪВ ФОРМАТА (АКО Е НАТИСНАТ БУТОН "РЕДАКТИРАЙ")
$edit_mode = false;
$trt = ['id' => '', 'patient_id' => '', 'doctor_id' => '', 'treatment_date' => '', 'duration' => '', 'diagnosis' => ''];

if (isset($_GET['edit'])) {
    $edit_mode = true;
    $stmt = $pdo->prepare("SELECT * FROM treatments WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $trt = $stmt->fetch();
}

require 'header.php';
?>

<h2>Управление на Лечения</h2>

<?php
echo $msg; 
?>

<div class="card">
    <h3><?php if($edit_mode) {
        echo "Редактиране на лечение"; 
    } else {
        echo "Добави ново лечение";
    } ?></h3>
    
    <form method="POST">
        
        <!-- Скрито поле, което пази ID-то на лечението -->
        <?php if($edit_mode): ?>
            <input type="hidden" name="treatment_id" value="<?php echo $trt['id']; ?>">
        <?php endif; ?>
            
        <div class="form-group">
            <label>Пациент:</label>
            <select name="patient_id" required>
                <option value="">Избери:  </option>
                <?php
                $p_stmt = $pdo->query("SELECT id, name FROM patients");
                while ($p = $p_stmt->fetch()){
                    // Ако редактираме, маркираме запазения пациент
                    $selected = ($trt['patient_id'] == $p['id']) ? 'selected' : '';
                    echo "<option value='{$p['id']}'{$selected}>{$p['name']}</option>";
                }?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Лекуващ лекар:</label>
            <select name="doctor_id" required>
                <option value="">Избери: </option>
                <?php
                $d_stmt = $pdo->query("SELECT id, name, specialty FROM doctors");
                while ($d = $d_stmt->fetch()){
                    // Ако редактираме, маркираме запазения лекар
                    $selected = ($trt['doctor_id'] == $d['id']) ? 'selected' : '';
                    echo "<option value='{$d['id']}'{$selected}>Д-р {$d['name']} ({$d['specialty']})</option>";
                }?>  
            </select>
        </div>
        
        <div class="form-group">
            <label>Дата на започване:</label>
            <input type="date" name="treatment_date" value="<?php echo $trt['treatment_date']; ?>" required>
        </div>
        
        <div class="form-group">
            <label>Продължителност (в дни):</label>
            <input type="number" name="duration" min="1" value="<?php echo $trt['duration']; ?>" required>
        </div>
        
        <div class="form-group">
            <label>Диагноза:</label>
            <input type="text" name="diagnosis" value="<?php echo $trt['diagnosis']; ?>" required>
        </div>
        
         <div class="button-group">
            <?php if($edit_mode): ?>
                <button type="submit" name="update_treatment" class="btn">Запази промените</button>
                <a href="treatments.php" class="btn btn-danger">Отказ</a>
            <?php else: ?>
                <button type="submit" name="save_treatment" class="btn">Запази лечение</button>
            <?php endif; ?>
         </div>
    </form>
</div>

<h3>Всички лечения</h3>
<table>
    <tr>
        <th>Пациент</th>
        <th>Лекар</th>
        <th>Дата</th>
        <th>Дни</th>
        <th>Диагноза</th>
        <th>Действие</th>
    </tr>
    
    <?php
    // JOIN
    $sql = "SELECT t.id, p.name as patient_name, d.name as doctor_name, t.treatment_date, t.duration, t.diagnosis 
            FROM treatments t
            JOIN patients p ON t.patient_id = p.id
            JOIN doctors d ON t.doctor_id = d.id
            ORDER BY t.treatment_date DESC";
    $stmt = $pdo->query($sql);
    
    while ($row = $stmt->fetch()) {
        echo "<tr>
                <td>{$row['patient_name']}</td>
                <td>Д-р {$row['doctor_name']}</td>
                <td>{$row['treatment_date']}</td>
                <td>{$row['duration']}</td>
                <td>{$row['diagnosis']}</td>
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

