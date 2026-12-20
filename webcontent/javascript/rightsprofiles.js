// The checkboxes of the rights of a user, group or rights profile: all, none, those of a profile, or as stored.
function checkRights(elements, checked) {
    for (var c = 0; c < elements.length; c++) {
        elements[c].checked = checked;
    }
}
function deselectAllRights() {
    checkRights(document.getElementsByClassName('rightbox'), false);
}
function selectAllRights() {
    checkRights(document.getElementsByClassName('rightbox'), true);
}
function deselectProfile() {
    var dropdown = document.getElementById('uncheckrightsprofile');
    if (dropdown.value != '') {
        checkRights(document.getElementsByClassName(dropdown.value), false);
    }
}
function selectProfile() {
    var dropdown = document.getElementById('checkrightsprofile');
    if (dropdown.value != '') {
        checkRights(document.getElementsByClassName(dropdown.value), true);
    }
}
function restoreRights() {
    checkRights(document.getElementsByClassName('rightbox_on'), true);
    checkRights(document.getElementsByClassName('rightbox_off'), false);
}
