document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', function() {
            document.querySelector('.nav').classList.toggle('mobile-active');
        });
    }
    
    document.querySelectorAll('form[data-ajax]').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(form);
            const action = form.getAttribute('action') || window.location.href;
            
            fetch(action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message || 'Success!', 'success');
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    }
                } else {
                    showNotification(data.error || 'An error occurred', 'error');
                }
            })
            .catch(error => {
                showNotification('Request failed: ' + error.message, 'error');
            });
        });
    });
    
    document.querySelectorAll('.search-autocomplete').forEach(function(input) {
        let timeout;
        input.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                const term = input.value;
                if (term.length >= 2) {
                    fetch('api/search.php?term=' + encodeURIComponent(term))
                        .then(response => response.json())
                        .then(data => {
                            showSearchResults(data, input);
                        });
                }
            }, 300);
        });
    });
    
    const backToTopBtn = document.createElement('button');
    backToTopBtn.innerHTML = '<i class="fas fa-chevron-up"></i>';
    backToTopBtn.className = 'back-to-top';
    backToTopBtn.style.cssText = 'position:fixed;bottom:20px;right:20px;width:50px;height:50px;background:var(--oromo-red);color:white;border:none;border-radius:50%;cursor:pointer;display:none;z-index:9999;';
    document.body.appendChild(backToTopBtn);
    
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            backToTopBtn.style.display = 'block';
        } else {
            backToTopBtn.style.display = 'none';
        }
    });
    
    backToTopBtn.addEventListener('click', function() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = 'notification notification-' + type;
    notification.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + message;
    notification.style.cssText = 'position:fixed;top:20px;right:20px;padding:15px 25px;background:' + (type === 'success' ? '#28a745' : '#dc3545') + ';color:white;border-radius:5px;z-index:10000;animation:slideIn 0.3s ease';
    
    const style = document.createElement('style');
    style.textContent = '@keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}';
    document.head.appendChild(style);
    
    document.body.appendChild(notification);
    
    setTimeout(function() {
        notification.style.animation = 'slideIn 0.3s ease reverse';
        setTimeout(function() {
            notification.remove();
        }, 300);
    }, 3000);
}

function showSearchResults(results, input) {
    let resultsDiv = input.parentElement.querySelector('.search-results');
    if (!resultsDiv) {
        resultsDiv = document.createElement('div');
        resultsDiv.className = 'search-results';
        resultsDiv.style.cssText = 'position:absolute;top:100%;left:0;right:0;background:white;border:1px solid var(--border-color);border-radius:0 0 5px 5px;max-height:300px;overflow-y:auto;z-index:1000;';
        input.parentElement.style.position = 'relative';
        input.parentElement.appendChild(resultsDiv);
    }
    
    if (results.length === 0) {
        resultsDiv.innerHTML = '<div style="padding:15px;color:#666;">No results found</div>';
    } else {
        resultsDiv.innerHTML = results.map(function(result) {
            return '<a href="opac-detail.php?id=' + result.id + '" style="display:block;padding:10px 15px;border-bottom:1px solid #eee;color:inherit;text-decoration:none;">' +
                   '<strong>' + result.title + '</strong><br>' +
                   '<small style="color:#666;">' + (result.author || 'Unknown Author') + '</small></a>';
        }).join('');
    }
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.search-autocomplete')) {
        document.querySelectorAll('.search-results').forEach(function(div) {
            div.remove();
        });
    }
});
