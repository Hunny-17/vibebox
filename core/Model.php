<?php

// ========================================
// Model - Base class cho tat ca model
// Cung cap ket noi PDO de cac model con thao tac database
// Moi Model tuong ung voi 1 bang trong database
// ========================================

class Model
{
    protected PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }
}
