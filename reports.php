<?php
    require 'config.php';
    require 'header.php';
?>

<h2>Търсене и Справки</h2>

<div class="card">
    <h3>Търсене на лечения по филтър</h3>
    
    <form method="GET" class="filter-form">
        
        <div class="form-group">
            <label>Име на пациент / лекар / диагноза:</label>
            <input type="text" name="search" value="
                <?php 
                if (isset($_GET['search'])) {
                    echo $_GET['search']; 
                } 
                ?>" 
                placeholder="Ключова дума">
        </div>
        
        <div class="form-group">
            <label>От дата:</label>
            <input type="date" name="start_date" value="
                <?php
                if (isset($_GET['start_date'])) {
                    echo $_GET['start_date']; 
                } 
                ?>">
        </div>
        
        <div class="form-group">
            <label>До дата:</label>
            <input type="date" name="end_date" value="
                <?php
                if (isset($_GET['end_date'])) {
                    echo $_GET['end_date']; 
                } 
                ?>">
        </div>
        
        <div class="form-group">
            <label>Сортиране по:</label>
            <select name="order_by">
                <option value="t.treatment_date DESC" 
                    <?php 
                    if (isset($_GET['order_by']) && $_GET['order_by'] == 't.treatment_date DESC') {
                        echo 'selected'; 
                    } 
                    ?>>
                    Дата (най-нови)
                </option>
                
                <option value="t.treatment_date ASC" 
                    <?php
                    if (isset($_GET['order_by']) && $_GET['order_by'] == 't.treatment_date ASC') {
                        echo 'selected';
                    } 
                    ?>>
                    Дата (най-стари)
                </option>
                
                <option value="t.diagnosis ASC" 
                    <?php 
                    if (isset($_GET['order_by']) && $_GET['order_by'] == 't.diagnosis ASC') {
                        echo 'selected';   
                    } 
                    ?>>
                    Диагноза
                </option>
            </select>
        </div>
        
        <div class="button-group">
            <button type="submit" class="btn">Търси</button>
            <a href="reports.php" class="btn btn-danger">Изчисти</a>
        </div>
    </form>
</div>

<?php
// заявка за търсене
$where = [];
$params = [];

if (!empty($_GET['search'])) {
    $where[] = "(p.name LIKE ? OR d.name LIKE ? OR t.diagnosis LIKE ?)";
    $kw = "%" . trim($_GET['search']) . "%"; // LIKE % % означава че ще взима стойности, които не съвпадът точно, а просто съдържад една и съща дума
    array_push($params, $kw, $kw, $kw);
}

if (!empty($_GET['start_date'])) {
    $where[] = "t.treatment_date >= ?";
    $params[] = $_GET['start_date'];
}

if (!empty($_GET['end_date'])) {
    $where[] = "t.treatment_date <= ?";
    $params[] = $_GET['end_date'];
}

// Ако в масива има условия ги слепваме
$where_clause = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";

// Проверяваме дали има избрано сортиране
$order = isset($_GET['order_by']) ? $_GET['order_by'] : "t.treatment_date DESC";

// Сглобяваме финалната заявка
$sql = "SELECT p.name as patient_name, d.name as doctor_name, t.treatment_date, t.diagnosis 
        FROM treatments t
        JOIN patients p ON t.patient_id = p.id
        JOIN doctors d ON t.doctor_id = d.id
        $where_clause
        ORDER BY $order";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();
?>

<h3>Резултати от търсенето (Общо: 
    <?php
        echo count($results);
    ?>
    )</h3>

<table>
    <tr>
        <th>Пациент</th>
        <th>Лекар</th>
        <th>Дата</th>
        <th>Диагноза</th>
    </tr>
    
    <?php foreach ($results as $row): ?>
        <tr>
            <td> <?php echo $row['patient_name'];  ?></td>
            <td>Д-р <?php echo $row['doctor_name'];?></td>
            <td> <?php echo $row['treatment_date'];?></td>
            <td> <?php echo $row['diagnosis']; ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<br><hr><br>

<h3>Топ 5 класация по брой лечения за лекари</h3>
<table>
    <tr>
        <th>Лекар</th>
        <th>Специалност</th>
        <th>Брой проведени лечения</th>
    </tr>
    
    <?php
    // GROUP BY заявка за Топ 5
    $top_sql = "SELECT d.name, d.specialty, COUNT(t.id) as total_treatments
                FROM doctors d
                LEFT JOIN treatments t ON d.id = t.doctor_id
                GROUP BY d.id
                ORDER BY total_treatments DESC
                LIMIT 5";
    $top_stmt = $pdo->query($top_sql);
    
    while ($row = $top_stmt->fetch()) {
        echo "<tr>
                <td>Д-р {$row['name']}</td>
                <td>{$row['specialty']}</td>
                <td><strong>{$row['total_treatments']}</strong></td>
              </tr>";
    }
    ?>
</table>

<?php
    require 'footer.php'; 
?>

