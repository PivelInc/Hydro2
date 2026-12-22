<?php

namespace Pivel\Hydro2Identity\Models;

enum Permissions : string
{
    case ViewAdminPanel = 'pivel/hydro2admin/viewadminpanel';
    case ManageHydro2Configuration = 'pivel/hydro2tidal/managehydro2configuration';
    case ManagePersistenceProfiles = 'pivel/hydro2admin/managepersistenceprofiles';
    case ManageOutboundEmailProfiles = 'pivel/hydro2admin/manageoutboundemailprofiles';
    case ViewUsers = 'pivel/hydro2identity/viewusers';
    case ManageUsers = 'pivel/hydro2identity/manageusers';
    case CreateUsers = 'pivel/hydro2identity/createusers';
    case CreateUserRoles = 'pivel/hydro2identity/createuserroles';
    case ManageUserRoles = 'pivel/hydro2identity/manageuserroles';
    case ViewUserSessions = 'pivel/hydro2identity/viewusersessions';
    case EndUserSessions = 'pivel/hydro2identity/endusersessions';
}