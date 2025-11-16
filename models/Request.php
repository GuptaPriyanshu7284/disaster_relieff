<?php
// Database connection is handled by the calling script

class Request {
    private $conn;
    private $table_name = "requests";

    public $id;
    public $user_id;
    public $incident_id;
    public $resource_type;
    public $title;
    public $description;
    public $quantity_needed;
    public $urgency;
    public $location_lat;
    public $location_lng;
    public $location_address;
    public $status;
    public $assigned_to;
    public $assigned_resource_id;
    public $notes;
    public $expires_at;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET user_id=:user_id, incident_id=:incident_id, resource_type=:resource_type,
                      title=:title, description=:description, quantity_needed=:quantity_needed,
                      urgency=:urgency, location_lat=:location_lat, location_lng=:location_lng,
                      location_address=:location_address, expires_at=:expires_at";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->resource_type = htmlspecialchars(strip_tags($this->resource_type));
        $this->urgency = htmlspecialchars(strip_tags($this->urgency));
        $this->location_address = htmlspecialchars(strip_tags($this->location_address));

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":incident_id", $this->incident_id);
        $stmt->bindParam(":resource_type", $this->resource_type);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":quantity_needed", $this->quantity_needed);
        $stmt->bindParam(":urgency", $this->urgency);
        $stmt->bindParam(":location_lat", $this->location_lat);
        $stmt->bindParam(":location_lng", $this->location_lng);
        $stmt->bindParam(":location_address", $this->location_address);
        $stmt->bindParam(":expires_at", $this->expires_at);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function getAll($limit = 20, $offset = 0, $filters = []) {
        $where_conditions = [];
        $params = [];

        if (!empty($filters['resource_type'])) {
            $where_conditions[] = "r.resource_type = :resource_type";
            $params[':resource_type'] = $filters['resource_type'];
        }

        if (!empty($filters['status'])) {
            $where_conditions[] = "r.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['urgency'])) {
            $where_conditions[] = "r.urgency = :urgency";
            $params[':urgency'] = $filters['urgency'];
        }

        if (!empty($filters['user_id'])) {
            $where_conditions[] = "r.user_id = :user_id";
            $params[':user_id'] = $filters['user_id'];
        }

        if (!empty($filters['search'])) {
            $where_conditions[] = "(r.title LIKE :search OR r.description LIKE :search OR r.location_address LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

        $query = "SELECT r.*, u.name as user_name, u.phone as user_phone,
                         a.name as assigned_to_name, i.title as incident_title
                  FROM " . $this->table_name . " r
                  LEFT JOIN users u ON r.user_id = u.id
                  LEFT JOIN users a ON r.assigned_to = a.id
                  LEFT JOIN incidents i ON r.incident_id = i.id
                  " . $where_clause . "
                  ORDER BY 
                    CASE r.urgency 
                      WHEN 'critical' THEN 1 
                      WHEN 'high' THEN 2 
                      WHEN 'medium' THEN 3 
                      WHEN 'low' THEN 4 
                    END,
                    r.created_at DESC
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
        $query = "SELECT r.*, u.name as user_name, u.phone as user_phone, u.email as user_email,
                         a.name as assigned_to_name, i.title as incident_title
                  FROM " . $this->table_name . " r
                  LEFT JOIN users u ON r.user_id = u.id
                  LEFT JOIN users a ON r.assigned_to = a.id
                  LEFT JOIN incidents i ON r.incident_id = i.id
                  WHERE r.id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return false;
    }

    public function updateStatus($id, $status, $assigned_to = null, $notes = null) {
        $query = "UPDATE " . $this->table_name . " 
                  SET status=:status, assigned_to=:assigned_to, notes=:notes
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":assigned_to", $assigned_to);
        $stmt->bindParam(":notes", $notes);
        $stmt->bindParam(":id", $id);

        return $stmt->execute();
    }

    public function getRequestStats() {
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
                    SUM(CASE WHEN status = 'dispatched' THEN 1 ELSE 0 END) as dispatched,
                    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                    SUM(CASE WHEN urgency = 'critical' THEN 1 ELSE 0 END) as critical
                  FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getPendingRequests($limit = 10) {
        $query = "SELECT r.*, u.name as user_name, u.phone as user_phone
                  FROM " . $this->table_name . " r
                  LEFT JOIN users u ON r.user_id = u.id
                  WHERE r.status = 'pending'
                  ORDER BY 
                    CASE r.urgency 
                      WHEN 'critical' THEN 1 
                      WHEN 'high' THEN 2 
                      WHEN 'medium' THEN 3 
                      WHEN 'low' THEN 4 
                    END,
                    r.created_at ASC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
