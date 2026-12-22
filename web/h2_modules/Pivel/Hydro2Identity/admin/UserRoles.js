import H from "/h2_modules/Pivel/Hydro2/dom.js";
import { FormField } from "/h2_modules/Pivel/Hydro2UI/components/Form/FormField.js";
import { RichSelect } from "/h2_modules/Pivel/Hydro2UI/components/Form/RichSelect.js";
import "/h2_modules/Pivel/Hydro2UI/components/RichTable/RichTable.js";

var user_roles_table_renderer = function(table) {
                table._nextRowId = 0;
                if (table._data.length == 0) {
                    if (table._hasContextMenu) {
                        table._table.Nodes("tbody").HTML("<tr><td class=\"placeholder\" colspan=\"20\">No data</td><td></td></tr>");
                    } else {
                        table._table.Nodes("tbody").HTML("<tr><td class=\"placeholder\" colspan=\"20\">No data</td></tr>");   
                    }
                    return;
                }
                var tbodyHtml = "";
                for (var row of table._data) {
                    if (table._hasContextMenu) {
                        tbodyHtml += "<tr data-row=\"" + table._nextRowId + "\">";
                    } else {
                        tbodyHtml += "<tr>";
                    }
                    for (var property of table._columns) {
                        if (property == 'permissions') {
                            var value = "";
                            for (let i=0; i < row['permissions'].length; i++) {
                                if (i == 2 && row['permissions'].length > 3) {
                                    value += "...and " + (row['permissions'].length-2) + " more";
                                    break;
                                }
                                var permission = user_role_avail_permissions[row["permissions"][i]["key"]] || {};
                                var name = permission["name"] ?? row["permissions"][i]["name"] ?? row["permissions"][i]["key"];
                                value += ""+name+"<br />";
                            }
                            if (value == "") {
                                value = "None";
                            }
                        } else {
                            value = row[property];
                            if (value === true) {
                                value = "Yes";
                            } else if (value === false) {
                                value = "No";
                            } else if (value === null) {
                                value = "N/A";
                            }
                            value = H.HtmlEncode(value);
                        }

                        

                        tbodyHtml += "<td>" + value + "</td>";
                    }
                    if (table._hasContextMenu) {
                        tbodyHtml += "<td><button type=\"button\" class=\"rich-table-context-btn\" aria-label=\"More row actions\" data-row=\"" + table._nextRowId + "\">...</button></td>";
                        table._nextRowId++;
                    }
                    tbodyHtml += "</tr>";
                }
                table._e.Nodes("tbody").HTML(tbodyHtml);

                if (table._hasContextMenu) {
                    table._contextButtons = table._table.Nodes(".rich-table-context-btn");
                    table._contextButtons.AddEventHandler("click", table._contextMenuClick.bind(table));
                    table._table.Nodes("tbody > tr").AddEventHandler("contextmenu", table._contextMenuClick.bind(table));
                }
            }

            var user_roles_table = document.querySelector("#user_roles_table").controller;
            user_roles_table._customRenderer = user_roles_table_renderer;
            user_roles_table._showDetailHandler = userRolesShowDetailCallback;
            user_roles_table._showEditHandler = userRolesShowEditCallback;

            var user_roles_create_name = new FormField("#user_role_create_form_name");
            var user_roles_create_description = new FormField("#user_role_create_form_description");
            var user_roles_create_max_login_attempts = new FormField("#user_role_create_form_max_login_attempts");
            var user_roles_create_max_session_length = new FormField("#user_role_create_form_max_session_length");
            var user_roles_create_max_password_age = new FormField("#user_role_create_form_max_password_age");
            var user_roles_create_days_until_2fa = new FormField("#user_role_create_form_days_until_2fa");
            var user_roles_create_challenge_interval = new FormField("#user_role_create_form_challenge_interval");
            var user_roles_create_max_2fa_attempts = new FormField("#user_role_create_form_max_2fa_attempts");
            var user_roles_create_permissions = new RichSelect("#user_role_create_form_permissions");

            var user_roles_edit_name = new FormField("#user_role_edit_form_name");
            var user_roles_edit_id = new FormField("#user_role_edit_form_id");
            var user_roles_edit_description = new FormField("#user_role_edit_form_description");
            var user_roles_edit_max_login_attempts = new FormField("#user_role_edit_form_max_login_attempts");
            var user_roles_edit_max_session_length = new FormField("#user_role_edit_form_max_session_length");
            var user_roles_edit_max_password_age = new FormField("#user_role_edit_form_max_password_age");
            var user_roles_edit_days_until_2fa = new FormField("#user_role_edit_form_days_until_2fa");
            var user_roles_edit_challenge_interval = new FormField("#user_role_edit_form_challenge_interval");
            var user_roles_edit_max_2fa_attempts = new FormField("#user_role_edit_form_max_2fa_attempts");
            var user_roles_edit_permissions = new RichSelect("#user_role_edit_form_permissions");

            H.Nodes("#user_role_create_form").AddEventHandler("submit", onUserRoleCreateFormSubmit);
            H.Nodes("#user_role_edit_form").AddEventHandler("submit", onUserRoleEditFormSubmit);

            function fillUserRolePermissions() {
                var request = new H.AjaxRequest("GET", "/api/hydro2/identity/permissions");
                request.Send(_fillUserRolePermissionsCallback);
            }

            var user_role_avail_permissions = {};

            function _fillUserRolePermissionsCallback(response) {
                if (response.Status == H.StatusCode.OK) {
                    var options = [];
                    for (const p of response.ResponseObject) {
                        user_role_avail_permissions[p["fullkey"]] = p;
                        options.push({
                            "value": p["fullkey"],
                            "text": p["vendor"] + " / " + p["package"] + " / " + p["key"],
                            "selected": false,
                        })
                    }

                    user_roles_create_permissions.SetOptions(options);
                    user_roles_edit_permissions.SetOptions(options);
                } else {
                    console.warn("Unable to load available user-role permissions.", response);
                }
                user_roles_table.Load();
            }

            fillUserRolePermissions();

            function userRolesShowDetailCallback(data) {
                H.Nodes("#user_role_detail_name").Text(data["name"]);
                H.Nodes("#user_role_detail_description").Text(data["description"]);
                H.Nodes("#user_role_detail_max_login_attempts").Text(data["max_login_attempts"]);
                H.Nodes("#user_role_detail_max_session_length").Text(data["max_session_length"]);
                H.Nodes("#user_role_detail_max_password_age").Text(data["max_password_age"]);
                H.Nodes("#user_role_detail_days_until_2fa").Text(data["days_until_2fa_setup_required"]);
                H.Nodes("#user_role_detail_challenge_interval").Text(data["challenge_interval"]);
                H.Nodes("#user_role_detail_max_2fa_attempts").Text(data["max_2fa_attempts"]);
                var permissions = "";
                for (const p of data["permissions"]) {
                    var permission = user_role_avail_permissions[p["key"]] || {};
                    var name = permission["name"] ?? p["name"] ?? p["key"];
                    permissions += "<tr>";
                    permissions += "<td>" + H.HtmlEncode(name) + "<br />";
                    if (permission["vendor"] && permission["package"] && permission["key"]) {
                        permissions += "<small>" + H.HtmlEncode(permission["vendor"]) + " / ";
                        permissions += H.HtmlEncode(permission["package"]) + " / ";
                        permissions += H.HtmlEncode(permission["key"]) + "</small>";
                    }
                    permissions += "</td>";
                    permissions += "<td>" + H.HtmlEncode(permission["description"] || "") + "</td>";
                    permissions += "</tr>";
                }
                H.Nodes("#user_role_detail_permissions").Nodes("tbody").HTML(permissions);
            }

            function userRolesShowEditCallback(data) {
                user_roles_edit_id.input.Value(data["id"]);
                user_roles_edit_name.input.Value(data["name"]);
                user_roles_edit_description.input.Value(data["description"]);
                user_roles_edit_max_login_attempts.input.Value(data["max_login_attempts"]);
                user_roles_edit_max_session_length.input.Value(data["max_session_length"]);
                user_roles_edit_max_password_age.input.Value(data["max_password_age"]);
                user_roles_edit_days_until_2fa.input.Value(data["days_until_2fa_setup_required"]);
                user_roles_edit_challenge_interval.input.Value(data["challenge_interval"]);
                user_roles_edit_max_2fa_attempts.input.Value(data["max_2fa_attempts"]);
                user_roles_edit_permissions.Value(data["permissions"].map(function(v) {
                    return v["key"];
                }));
            }

            function onUserRoleCreateFormSubmit(event) {
                event.preventDefault();
                SubmitUserRoleCreateForm();
                return false;
            }

            function onUserRoleEditFormSubmit(event) {
                event.preventDefault();
                SubmitUserRoleEditForm();
                return false;
            }

            function SubmitUserRoleCreateForm() {
                H.Nodes("#user_role_create_form_submit").Disable();
                var request = new H.AjaxRequest("POST", "/api/hydro2/identity/userroles");
                request.SetJsonData({
                    "name": user_roles_create_name.input.Value(),
                    "description": user_roles_create_description.input.Value(),
                    "max_login_attempts": user_roles_create_max_login_attempts.input.Value(),
                    "max_session_length": user_roles_create_max_session_length.input.Value(),
                    "max_password_age": user_roles_create_max_password_age.input.Value(),
                    "days_until_2fa_setup_required": user_roles_create_days_until_2fa.input.Value(),
                    "challenge_interval": user_roles_create_challenge_interval.input.Value(),
                    "max_2fa_attempts": user_roles_create_max_2fa_attempts.input.Value(),
                    "permissions": user_roles_create_permissions.Value(),
                });
                request.Send(r => _submitUserRoleCallback(r, "User role created successfully!"));
            }

            function SubmitUserRoleEditForm() {
                H.Nodes("#user_role_edit_form_submit").Disable();
                var request = new H.AjaxRequest("POST", "/api/hydro2/identity/userroles/" + user_roles_edit_id.input.Value());
                request.SetJsonData({
                    "name": user_roles_edit_name.input.Value(),
                    "description": user_roles_edit_description.input.Value(),
                    "max_login_attempts": user_roles_edit_max_login_attempts.input.Value(),
                    "max_session_length": user_roles_edit_max_session_length.input.Value(),
                    "max_password_age": user_roles_edit_max_password_age.input.Value(),
                    "days_until_2fa_setup_required": user_roles_edit_days_until_2fa.input.Value(),
                    "challenge_interval": user_roles_edit_challenge_interval.input.Value(),
                    "max_2fa_attempts": user_roles_edit_max_2fa_attempts.input.Value(),
                    "permissions": user_roles_edit_permissions.Value(),
                });
                request.Send(r => _submitUserRoleCallback(r, "Changes saved!"));
            }

            function _submitUserRoleCallback(response, successMessage) {
                if (response.Status == H.StatusCode.Created || response.Status == H.StatusCode.NoContent) {
                    user_roles_table.ShowToast(successMessage, false, "success");
                    user_roles_table.Load();
                    user_roles_table.HideOverlays();
                    user_roles_create_name.input.Value("New Role");
                    user_roles_create_description.input.Value("");
                    user_roles_create_max_login_attempts.input.Value(5);
                    user_roles_create_max_session_length.input.Value(43200);
                    user_roles_create_max_password_age.input.Value("");
                    user_roles_create_days_until_2fa.input.Value(3);
                    user_roles_create_challenge_interval.input.Value(21600);
                    user_roles_create_max_2fa_attempts.input.Value(5);
                    user_roles_create_permissions.Clear();

                    user_roles_edit_id.input.Value("");
                    user_roles_edit_name.input.Value("");
                    user_roles_edit_description.input.Value("");
                    user_roles_edit_max_login_attempts.input.Value("");
                    user_roles_edit_max_session_length.input.Value("");
                    user_roles_edit_max_password_age.input.Value("");
                    user_roles_edit_days_until_2fa.input.Value("");
                    user_roles_edit_challenge_interval.input.Value("");
                    user_roles_edit_max_2fa_attempts.input.Value("");
                    user_roles_edit_permissions.Clear();
                    H.Nodes("#user_role_create_form_submit").Enable();
                    H.Nodes("#user_role_edit_form_submit").Enable();
                    return;
                }

                if (response.Status == H.StatusCode.InternalServerError) {
                    user_roles_table.ShowToast("There was a problem with the server.", false, "error");
                } else if (response.Status == H.StatusCode.NotFound) {
                    user_roles_table.ShowToast("You don't have permission to do this.", false, "error");
                } else {
                    console.log(response);
                    user_roles_table.ShowToast("There was an unknown error.", false, "error");
                }
                
                H.Nodes("#user_role_create_form_submit").Enable();
                H.Nodes("#user_role_edit_form_submit").Enable();
            }