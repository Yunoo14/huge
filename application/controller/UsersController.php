<?php

/**
 * A6: Liste aller Benutzer mit ihrer Gruppe.
 * Jeder angemeldete Benutzer darf sie sehen, egal in welcher Gruppe. Hier wird nur angezeigt, nichts geändert.
 */
class UsersController extends Controller
{
    public function __construct()
    {
        parent::__construct();

        // nur für angemeldete Benutzer (jede Gruppe)
        Auth::checkAuthentication();
    }

    /**
     * /users oder /users/index: Benutzerliste als DataTable
     */
    public function index()
    {
        $this->View->render('users/index', array(
            'users' => UserModel::getPublicProfilesOfAllUsers())
        );
    }
}
