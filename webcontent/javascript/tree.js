// Collapsing and expanding the topic trees, and the subscriptions of users and publications to topics.
// updateFrom() is in updater.js.
function showElement(id, show) {
    var element = document.getElementById(id);
    if (element) {
        element.style.display = show ? '' : 'none';
    }
}

function collapse(topic_id, collapseCallback) {
    showElement('min_topic_' + topic_id, false);
    showElement('plus_topic_' + topic_id, true);
    showElement('topic_children_' + topic_id, false);
    if (collapseCallback != "") {
        updateFrom('', collapseCallback);
    }
}

function expand(topic_id, expandCallback) {
    showElement('min_topic_' + topic_id, true);
    showElement('plus_topic_' + topic_id, false);
    showElement('topic_children_' + topic_id, true);
    if (expandCallback != "") {
        updateFrom('', expandCallback);
    }
}

/* subscriptionCallback is an url that must be suffixed with '/(un)subscribe/topic_id/user_id' */
function toggleSubscription(user_id, topic_id, subscriptionCallback) {
    toggleTopicSubscription(topic_id, subscriptionCallback + '/%s/' + topic_id + '/' + user_id);
}

/* subscriptionCallback is an url that must be suffixed with '/(un)subscribe/topic_id/pub_id' */
function togglePublicationSubscription(pub_id, topic_id, subscriptionCallback) {
    toggleTopicSubscription(topic_id, subscriptionCallback + '/%s/' + topic_id + '/' + pub_id);
}

// Subscribes or unsubscribes, and marks the topic and its subtopics as the server does
function toggleTopicSubscription(topic_id, url) {
    var subscribed = document.getElementById('subscription_' + topic_id).classList.contains('subscribedtopic');
    updateFrom('', url.replace('%s', subscribed ? 'unsubscribe' : 'subscribe'));
    var marks = document.querySelectorAll('#subscription_' + topic_id + ', #topic_children_' + topic_id
        + (subscribed ? ' .subscribedtopic' : ' .unsubscribedtopic'));
    for (var i = 0; i < marks.length; i++) {
        marks[i].classList.toggle('subscribedtopic', !subscribed);
        marks[i].classList.toggle('unsubscribedtopic', subscribed);
    }
}
