<?php
require_once(__DIR__ . "/../../config/config.php");
require_once(__DIR__ . "/functions.php");
ferror_log("Running admin_select_users.php with id_users=". $_POST["id_users"]);
if (isset($_POST["id_users"])) {
    $output = "";
    $f_link = f_sqlConnect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $id_user = intval($_POST["id_users"]);
    $sql = "SELECT * FROM users WHERE id_users = $id_user";
    ferror_log("Running SQL: ". $sql, FERROR_LOG_WARN);
    $res = mysqli_query($f_link, $sql);
    $output .= '
    <div class="table-responsive">
        <table class="table">';
    while($rowList = mysqli_fetch_array($res)) {
        $id_user = intval($rowList["id_users"]);
        $username = htmlspecialchars((string) $rowList["username"], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $name = htmlspecialchars((string) $rowList["name"], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $address = htmlspecialchars((string) $rowList["address"], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $roles = htmlspecialchars((string) $rowList["roles"], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $output .= '
            <tr>
                <td><h4 class="text-primary">'.$id_user.'</h4></td>
                <td><h4 class="text-info">'.$username.'</h4></td>
            </tr>
            <tr>
                <td><label>Name</label></td>
                <td>'.$name.'</td>
            </tr>
            <tr>
                <td><label>Address</label></td>
                <td>'.$address.'</td>
            </tr>
            <tr>
                <td><label>Last logged in</label></td>
                <td>'.($rowList["last_login_at"]
                    ? htmlspecialchars(date('M j, Y g:i A', strtotime($rowList["last_login_at"])))
                    : 'Never').'</td>
            </tr>
            <tr>
                <td><label>Roles</label></td>
                <td>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="view_role_user" value="user" '.
                        (strpos($rowList["roles"], 'user') !== FALSE ? 'checked' : '') .' disabled>
                        <label class="form-check-label" for="view_role_user">User</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="view_role_librarian" value="librarian" '.
                        (strpos($rowList["roles"], 'librarian') !== FALSE ? 'checked' : '') .' disabled>
                        <label class="form-check-label" for="view_role_librarian">Librarian</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="view_role_administrator" value="administrator" '.
                        (strpos($rowList["roles"], 'administrator') !== FALSE ? 'checked' : '') .' disabled>
                        <label class="form-check-label" for="view_role_administrator">Administrator</label>
                    </div>
                    <br><small class="text-muted">('.$roles.')</small>
                </td>
            </tr>';
    }
    $output .= '
        </table>
    </div>
    ';
    echo $output;
    mysqli_close($f_link);
}
?>
