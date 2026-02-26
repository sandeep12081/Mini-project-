from flask import Flask, render_template, request, redirect, session
from flask_sqlalchemy import SQLAlchemy
from werkzeug.security import generate_password_hash, check_password_hash

app = Flask(_name_)
app.secret_key = 'secret_key_for_session'
app.config['SQLALCHEMY_DATABASE_URI'] = 'sqlite:///voting.db'
db = SQLAlchemy(app)

# --- Database Models ---
class User(db.Model):
    id = db.Column(db.Integer, primary_key=True)
    username = db.Column(db.String(100), unique=True)
    password = db.Column(db.String(200))
    voted = db.Column(db.Boolean, default=False)

class Candidate(db.Model):
    id = db.Column(db.Integer, primary_key=True)
    name = db.Column(db.String(100))
    votes = db.Column(db.Integer, default=0)

# --- Routes ---
@app.route('/')
def home():
    return render_template('index.html')

@app.route('/register', methods=['GET', 'POST'])
def register():
    if request.method == 'POST':
        username = request.form['username']
        password = generate_password_hash(request.form['password'])
        user = User(username=username, password=password)
        db.session.add(user)
        db.session.commit()
        return redirect('/login')
    return render_template('register.html')

@app.route('/login', methods=['GET', 'POST'])
def login():
    if request.method == 'POST':
        username = request.form['username']
        password = request.form['password']
        user = User.query.filter_by(username=username).first()
        if user and check_password_hash(user.password, password):
            session['user_id'] = user.id
            return redirect('/vote')
        return "Invalid credentials"
    return render_template('login.html')

@app.route('/vote', methods=['GET', 'POST'])
def vote():
    if 'user_id' not in session:
        return redirect('/login')

    user = User.query.get(session['user_id'])
    candidates = Candidate.query.all()

    if user.voted:
        return redirect('/results')

    if request.method == 'POST':
        candidate_id = request.form['candidate']
        candidate = Candidate.query.get(candidate_id)
        candidate.votes += 1
        user.voted = True
        db.session.commit()
        return redirect('/results')

    return render_template('vote.html', candidates=candidates)

@app.route('/results')
def results():
    candidates = Candidate.query.all()
    return render_template('results.html', candidates=candidates)

@app.route('/logout')
def logout():
    session.pop('user_id', None)
    return redirect('/')

# --- Initialize database ---
@app.before_first_request
def create_tables():
    db.create_all()
    # Add candidates if not already present
    if Candidate.query.count() == 0:
        db.session.add_all([
            Candidate(name="Candidate A"),
            Candidate(name="Candidate B"),
            Candidate(name="Candidate C")
        ])
        db.session.commit()

if _name_ == '_main_':
    app.run(debug=True)