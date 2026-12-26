<?php
session_start(); require_once __DIR__.'/db.php';
function require_login(){if(empty($_SESSION['user_id'])){header('Location: login.php');exit;}}
function login_user($username,$password){global $db;$s=$db->prepare('SELECT * FROM users WHERE username=? LIMIT 1');$s->bind_param('s',$username);$s->execute();$u=$s->get_result()->fetch_assoc();if($u&&password_verify($password,$u['password'])){$_SESSION['user_id']=$u['id'];$_SESSION['nama']=$u['nama'];$_SESSION['role']=$u['role'];return true;}return false;}
