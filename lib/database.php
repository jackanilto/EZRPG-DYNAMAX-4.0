<?php
/**
 * Camada de banco (mysqli) no lugar do antigo ADOdb de 2009.
 * Mantém os mesmos nomes de métodos usados no jogo:
 * execute, query, getone, autoexecute, fetchrow, recordcount, insert_id, affected_rows.
 */
class GameResult
{
    private $rows;
    private $pos = 0;

    public function __construct(array $rows) { $this->rows = $rows; }
    public function fetchrow() { return $this->rows[$this->pos++] ?? false; }
    public function recordcount() { return count($this->rows); }
    public function all() { return $this->rows; }
}

class GameDB
{
    private $link;
    private $affected = 0;

    public function __construct($server, $user, $pass, $name)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $port = 3306;
        if (preg_match('/^(.+):(\d+)$/', $server, $m)) { $server = $m[1]; $port = (int)$m[2]; }
        $this->link = new mysqli($server, $user, $pass, $name, $port);
        $this->link->set_charset('utf8mb4');
    }

    public function execute($sql, $params = [])
    {
        $st = $this->link->prepare($sql);
        if ($params) {
            $params = array_values($params);
            $types = '';
            foreach ($params as $v) $types .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
            $st->bind_param($types, ...$params);
        }
        $st->execute();
        $res = $st->get_result();
        $this->affected = $st->affected_rows;
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $st->close();
        return new GameResult($rows);
    }

    public function query($sql, $params = []) { return $this->execute($sql, $params); }

    public function row($sql, $params = []) { return $this->execute($sql, $params)->fetchrow(); }

    public function getone($sql, $params = [])
    {
        $row = $this->row($sql, $params);
        return $row ? reset($row) : null;
    }

    /** Insere um array coluna => valor. */
    public function autoexecute($table, $data, $mode = 'INSERT')
    {
        $q = function ($n) { return '`' . str_replace('`', '', $n) . '`'; };
        $this->execute('insert into ' . $q($table) . ' (' . implode(',', array_map($q, array_keys($data)))
            . ') values (' . implode(',', array_fill(0, count($data), '?')) . ')', array_values($data));
        return true;
    }

    public function insert_id() { return $this->link->insert_id; }
    public function affected_rows() { return $this->affected; }
    public function raw($sql) { return $this->link->query($sql); }

    /** Tudo ou nada: se algo falhar no meio, nada é gravado. */
    public function transaction(callable $fn)
    {
        $this->link->begin_transaction();
        try {
            $r = $fn($this);
            $this->link->commit();
            return $r;
        } catch (Throwable $e) {
            $this->link->rollback();
            throw $e;
        }
    }
}
