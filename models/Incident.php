<?php
// Database connection is handled by the calling script

class Incident {
    private $conn;
    private $table_name = "incidents";

    public $id;
    public $title;
    public $description;
    public $location_lat;
    public $location_lng;
    public $location_address;
    public $severity;
    public $status;
    public $created_by;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET title=:title, description=:description, location_lat=:location_lat,
                      location_lng=:location_lng, location_address=:location_address,
                      severity=:severity, status=:status, created_by=:created_by";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->location_address = htmlspecialchars(strip_tags($this->location_address));
        $this->severity = htmlspecialchars(strip_tags($this->severity));
        $this->status = htmlspecialchars(strip_tags($this->status));

        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":location_lat", $this->location_lat);
        $stmt->bindParam(":location_lng", $this->location_lng);
        $stmt->bindParam(":location_address", $this->location_address);
        $stmt->bindParam(":severity", $this->severity);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":created_by", $this->created_by);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function getAll($limit = 20, $offset = 0, $filters = []) {
        $where_conditions = [];
        $params = [];

        if (!empty($filters['severity'])) {
            $where_conditions[] = "severity = :severity";
            $params[':severity'] = $filters['severity'];
        }

        if (!empty($filters['status'])) {
            $where_conditions[] = "status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $where_conditions[] = "(title LIKE :search OR description LIKE :search OR location_address LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

        $query = "SELECT i.*, u.name as created_by_name 
                  FROM " . $this->table_name . " i
                  LEFT JOIN users u ON i.created_by = u.id
                  " . $where_clause . "
                  ORDER BY 
                    CASE severity 
                      WHEN 'critical' THEN 1 
                      WHEN 'high' THEN 2 
                      WHEN 'medium' THEN 3 
                      WHEN 'low' THEN 4 
                    END,
                    created_at DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $query = "SELECT i.*, u.name as created_by_name 
                  FROM " . $this->table_name . " i
                  LEFT JOIN users u ON i.created_by = u.id
                  WHERE i.id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->title = $row['title'];
            $this->description = $row['description'];
            $this->location_lat = $row['location_lat'];
            $this->location_lng = $row['location_lng'];
            $this->location_address = $row['location_address'];
            $this->severity = $row['severity'];
            $this->status = $row['status'];
            $this->created_by = $row['created_by'];
            $this->created_at = $row['created_at'];
            return $row;
        }
        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET title=:title, description=:description, location_lat=:location_lat,
                      location_lng=:location_lng, location_address=:location_address,
                      severity=:severity, status=:status
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->location_address = htmlspecialchars(strip_tags($this->location_address));
        $this->severity = htmlspecialchars(strip_tags($this->severity));
        $this->status = htmlspecialchars(strip_tags($this->status));

        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":location_lat", $this->location_lat);
        $stmt->bindParam(":location_lng", $this->location_lng);
        $stmt->bindParam(":location_address", $this->location_address);
        $stmt->bindParam(":severity", $this->severity);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    public function getActiveIncidents() {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE status = 'active' 
                  ORDER BY severity DESC, created_at DESC 
                  LIMIT 10";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getIncidentStats() {
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
                    SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical
                  FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
